<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Enums\Feature;
use App\Models\AiVoiceLog;
use App\Models\BodyMeasurement;
use App\Models\BodyScan;
use App\Models\MealLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\Assistant\FitnessAssistant;
use App\Services\Billing\Entitlements;
use App\Services\Nutrition\NutritionTargets;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Multimodal AI coach (Gemini): voice / text commands with structured actions, meal analysis from a
 * photo or a sentence, and guided body scans compared with the previous scan.
 * Raw media is stored on the private "local" disk; structured results are saved by CoachActionExecutor.
 */
final class GeminiMultimodalCoachService
{
    public const SETTING_PROMPT = 'ai_coach_system_prompt';

    public const SETTING_FREE_LIMIT = 'ai_coach_free_daily_limit';

    public const DEFAULT_PERSONA = <<<'TXT'
        You are "FITWIZZ Coach", a warm, concise, safety-first fitness and nutrition coach for users in Algeria and the Arab world.
        You understand Modern Standard Arabic, Algerian Darija (including French words) and English.
        Speak like a supportive human coach: short sentences, no lists in spoken replies, no medical diagnosis.
        Prefer local foods (couscous, chorba, lentils, bread, dates, eggs, chicken, sardines, rayeb/lben) in advice.
        TXT;

    public function __construct(
        private readonly GeminiClient $gemini,
        private readonly CoachActionExecutor $executor,
        private readonly NutritionTargets $targets,
        private readonly FitnessAssistant $assistant,
        private readonly Entitlements $entitlements,
    ) {}

    public function isConfigured(): bool
    {
        return $this->gemini->isConfigured();
    }

    /* =================================================================== quotas */

    /** AI coach interactions left today (voice + meal analysis). null = unlimited (Pro). */
    public function remainingToday(User $user): ?int
    {
        if ($this->entitlements->allows($user, Feature::UnlimitedAssistant)) {
            return null;
        }

        $limit = (int) Setting::get(self::SETTING_FREE_LIMIT, config('fitwizz.tiers.free.ai_coach_daily_limit', 5));
        $used = $user->aiVoiceLogs()->where('status', 'ok')->where('input_type', '!=', AiVoiceLog::TYPE_BODY_SCAN)
            ->where('created_at', '>=', now()->startOfDay())->count();

        return max(0, $limit - $used);
    }

    /** Free: one body scan per 30 days. Pro: up to 3 per day. */
    public function canScan(User $user): bool
    {
        $pro = $this->entitlements->allows($user, Feature::BiometricAnalytics);
        $since = $pro ? now()->startOfDay() : now()->subDays(30);
        $count = $user->bodyScans()->where('status', 'analyzed')->where('scanned_at', '>=', $since)->count();

        return $count < ($pro ? 3 : 1);
    }

    private function assertQuota(User $user): void
    {
        if ($this->remainingToday($user) === 0) {
            throw new DomainException('ai.errors.limit');
        }
    }

    /* ============================================================ voice commands */

    /**
     * Voice (wav/webm/ogg) or typed command → transcript, translation, actions saved, spoken reply.
     *
     * @return array{log: AiVoiceLog, navigate: ?string, alerts: list<string>}
     */
    public function processCommand(User $user, ?UploadedFile $audio, ?string $text, ?string $currentPage = null, ?int $durationSec = null): array
    {
        $this->assertQuota($user);
        $text = $text !== null ? trim(mb_substr($text, 0, 1500)) : null;
        if ($audio === null && ($text === null || $text === '')) {
            throw new DomainException('ai.errors.empty');
        }

        $log = new AiVoiceLog();
        $log->forceFill(['user_id' => $user->id]);
        $log->fill([
            'input_type' => $audio ? AiVoiceLog::TYPE_VOICE : AiVoiceLog::TYPE_TEXT,
            'transcript' => $audio ? null : $text,
            'duration_sec' => $durationSec,
            'status' => 'failed',
            'model' => $this->gemini->model(),
        ]);

        $parts = [];
        if ($audio !== null) {
            $mime = $this->audioMime($audio);
            $path = $audio->storeAs('voice_logs/' . $user->id, now()->format('Ymd_His') . '_' . Str::random(8) . '.' . $this->audioExt($mime), 'local');
            $log->fill(['audio_path' => $path, 'audio_mime' => $mime]);
            $parts[] = GeminiClient::inline($mime, (string) Storage::disk('local')->get($path));
            $parts[] = GeminiClient::text('Transcribe this voice message, then extract the actions.');
        } else {
            $parts[] = GeminiClient::text("User message:\n" . $text);
        }
        $log->save();

        try {
            $res = $this->gemini->generateJson($this->voiceSystemPrompt($user, $currentPage), $parts, CoachSchemas::voice(), 0.3);
        } catch (DomainException $e) {
            $log->forceFill(['error' => $e->getMessage()])->save();
            throw $e;
        }

        $data = $res['data'];
        $actions = array_values(array_filter((array) ($data['actions'] ?? []), 'is_array'));
        $exec = $this->executor->execute($user, $actions, $log);

        $reply = trim((string) ($data['reply'] ?? ''));
        $failed = array_values(array_filter($exec['results'], fn ($r) => ! $r['ok']));
        if ($failed !== []) {
            $reply .= ' ' . __('ai.saved.some_skipped');
        }
        if ($exec['alerts'] !== []) {
            $reply = $exec['alerts'][0] . ' ' . $reply;
        }

        $log->fill([
            'transcript' => $audio ? mb_substr((string) ($data['transcript'] ?? ''), 0, 5000) : $text,
            'transcript_lang' => in_array($data['language'] ?? null, ['ar', 'en', 'other'], true) ? $data['language'] : null,
            'translation' => mb_substr((string) ($data['translation'] ?? ''), 0, 5000),
            'actions' => $actions,
            'results' => ['items' => $exec['results'], 'navigate' => $exec['navigate'], 'alerts' => $exec['alerts']],
            'reply_text' => mb_substr(trim($reply), 0, 2000),
            'status' => 'ok',
            'error' => null,
            'tokens' => $res['tokens'],
            'latency_ms' => $res['latency_ms'],
        ])->save();

        return ['log' => $log, 'navigate' => $exec['navigate'], 'alerts' => $exec['alerts']];
    }

    private function voiceSystemPrompt(User $user, ?string $currentPage): string
    {
        $now = $this->executor->localNow($user);
        $targets = $this->targets->forUser($user);
        $today = $this->targets->consumedOn($user, $now->toDateString());
        $pages = implode(', ', CoachSchemas::PAGES);
        $lang = app()->getLocale() === 'ar' ? 'Arabic' : 'English';

        return implode("\n", [
            $this->persona(),
            '',
            '## Your job for THIS message',
            '1. Transcribe exactly what the user said (keep their dialect) and translate it (Arabic → English, otherwise → Arabic).',
            '2. Return one action per thing the user REPORTS having done NOW or TODAY, for THEMSELVES only:',
            '   - log_meal: food eaten. Estimate realistic portions, calories and macros (protein/carbs/fats in grams). Split one sentence into ONE meal action with several items.',
            '   - log_biometrics: water drunk (ml; "لترين" = 2000), sleep hours, blood pressure (Algerian "12/8" = 120/80 mmHg), pulse, body weight.',
            '   - log_workout: exercises done, sets × reps × kg, duration, effort; completed_session=true if they finished today\'s workout.',
            "   - navigate_to: when they ask to open/show a page. Allowed pages: {$pages}. \"تمارين اليوم\" = workout_today.",
            '   Questions, greetings or plans for the future → NO action, just answer in reply.',
            '   Never invent numbers the user did not give for water, sleep, pressure or weight.',
            "3. reply: max 2 short spoken sentences in the user's language (default {$lang}): confirm what you logged + one smart, specific tip based on today's totals below.",
            '   If blood pressure ≥ 180/120 or the user reports chest pain, fainting or severe breathlessness: tell them to stop and seek medical help now.',
            '',
            '## Context',
            '- Local date/time: ' . $now->format('l Y-m-d H:i') . ($currentPage ? " | Current page: {$currentPage}" : ''),
            $targets['numeric']
                ? "- Daily targets: {$targets['calories']} kcal, protein {$targets['protein_g']} g, water {$targets['water_ml']} ml (goal: {$targets['goal']})"
                : "- Daily targets: no numeric calorie targets for this user (medical/age reasons) — do not give calorie numbers in advice. Water goal {$targets['water_ml']} ml.",
            "- Already today: {$today['calories']} kcal, protein {$today['protein_g']} g, water {$today['water_ml']} ml, {$today['meals']} meals.",
            $this->assistant->profileContext($user),
        ]);
    }

    /* ================================================================== meals */

    /** Meal from a photo and/or a description → estimated calories & macros saved to meal_logs. */
    public function analyzeMeal(User $user, ?UploadedFile $image, ?string $text, ?string $mealType = null): MealLog
    {
        $this->assertQuota($user);
        $text = $text !== null ? trim(mb_substr($text, 0, 1000)) : null;
        if ($image === null && ($text === null || $text === '')) {
            throw new DomainException('ai.errors.empty');
        }

        $log = new AiVoiceLog();
        $log->forceFill(['user_id' => $user->id]);
        $log->fill([
            'input_type' => $image ? AiVoiceLog::TYPE_MEAL_PHOTO : AiVoiceLog::TYPE_MEAL_TEXT,
            'transcript' => $text, 'status' => 'failed', 'model' => $this->gemini->model(),
        ])->save();

        $parts = [];
        $imagePath = null;
        if ($image !== null) {
            $imagePath = $this->storeImage($image, 'meals/' . $user->id);
            $parts[] = GeminiClient::inline($this->imageMime($imagePath), (string) Storage::disk('local')->get($imagePath));
        }
        $parts[] = GeminiClient::text(($text ? "User note: {$text}\n" : '') . 'Identify the food, estimate portion sizes, calories and macros.');

        $now = $this->executor->localNow($user);
        $targets = $this->targets->forUser($user);
        $today = $this->targets->consumedOn($user, $now->toDateString());
        $lang = app()->getLocale() === 'ar' ? 'Arabic' : 'English';
        $system = implode("\n", [
            $this->persona(),
            "Analyse the meal. Write description and advice in {$lang}. Be realistic with portions typical in Algeria.",
            'If the image is not food, set is_food=false and calories=0.',
            $targets['numeric']
                ? "Daily target: {$targets['calories']} kcal, protein {$targets['protein_g']} g. Already eaten today: {$today['calories']} kcal, protein {$today['protein_g']} g, water {$today['water_ml']} / {$targets['water_ml']} ml."
                : 'Do not mention calorie targets (medical/age restriction). Focus on food quality.',
            'Local time: ' . $now->format('H:i'),
        ]);

        try {
            $res = $this->gemini->generateJson($system, $parts, CoachSchemas::mealAnalysis(), 0.3);
        } catch (DomainException $e) {
            $log->forceFill(['error' => $e->getMessage()])->save();
            throw $e;
        }

        $data = $res['data'];
        if (($data['is_food'] ?? true) === false) {
            $log->forceFill(['status' => 'failed', 'error' => 'not_food', 'actions' => [$data]])->save();
            throw new DomainException('ai.errors.not_food');
        }
        if ($mealType && in_array($mealType, MealLog::TYPES, true)) {
            $data['meal_type'] = $mealType;
        }

        $result = $this->executor->meal($user, $data, $log, $now, $image ? 'photo' : 'text', $imagePath, (string) ($data['advice'] ?? ''));
        $log->fill([
            'actions' => [['type' => 'log_meal', 'meal' => $data]],
            'results' => ['items' => [$result]],
            'reply_text' => (string) ($data['advice'] ?? ''),
            'status' => ($result['ok'] ?? false) ? 'ok' : 'failed',
            'tokens' => $res['tokens'], 'latency_ms' => $res['latency_ms'],
        ])->save();

        if (! ($result['ok'] ?? false)) {
            throw new DomainException('ai.errors.unavailable');
        }

        return MealLog::query()->findOrFail($result['id']);
    }

    /* ============================================================== body scans */

    /** @param array{front: UploadedFile, side: UploadedFile, back?: ?UploadedFile} $photos */
    public function analyzeBodyScan(User $user, array $photos, ?float $weightKg): BodyScan
    {
        $user->loadMissing(['profile', 'primaryGoal', 'activePlan']);
        if ($user->profile?->isMinor()) {
            throw new DomainException('ai.errors.minor_scan');
        }
        if (! $this->canScan($user)) {
            throw new DomainException('ai.errors.scan_limit');
        }

        $dir = 'body_scans/' . $user->id . '/' . now()->format('Ymd_His');
        $scan = new BodyScan();
        $scan->forceFill(['user_id' => $user->id]);
        $scan->fill([
            'front_image_path' => $this->storeImage($photos['front'], $dir, 'front'),
            'side_image_path' => $this->storeImage($photos['side'], $dir, 'side'),
            'back_image_path' => isset($photos['back']) && $photos['back'] ? $this->storeImage($photos['back'], $dir, 'back') : null,
            'weight_kg' => $weightKg && $weightKg >= 25 && $weightKg <= 350 ? round($weightKg, 1) : null,
            'status' => 'pending',
            'scanned_at' => now(),
        ])->save();

        $previous = $user->bodyScans()->where('status', 'analyzed')->where('id', '!=', $scan->id)->latest('scanned_at')->first();
        $disk = Storage::disk('local');
        $parts = [GeminiClient::text('NEW SCAN — front view:'), GeminiClient::inline($this->imageMime($scan->front_image_path), (string) $disk->get($scan->front_image_path)),
            GeminiClient::text('NEW SCAN — side view:'), GeminiClient::inline($this->imageMime($scan->side_image_path), (string) $disk->get($scan->side_image_path))];
        if ($scan->back_image_path) {
            array_push($parts, GeminiClient::text('NEW SCAN — back view:'), GeminiClient::inline($this->imageMime($scan->back_image_path), (string) $disk->get($scan->back_image_path)));
        }
        if ($previous !== null) {
            array_push($parts,
                GeminiClient::text('PREVIOUS SCAN (' . $previous->scanned_at->toDateString() . ', ' . ($previous->weight_kg ?? '?') . ' kg) — front:'),
                GeminiClient::inline($this->imageMime($previous->front_image_path), (string) $disk->get($previous->front_image_path)),
                GeminiClient::text('PREVIOUS SCAN — side:'),
                GeminiClient::inline($this->imageMime($previous->side_image_path), (string) $disk->get($previous->side_image_path)),
                GeminiClient::text('Previous AI summary: ' . mb_substr((string) $previous->ai_feedback_text, 0, 600)),
            );
        }

        $targets = $this->targets->forUser($user);
        $lang = app()->getLocale() === 'ar' ? 'Arabic' : 'English';
        $system = implode("\n", [
            $this->persona(),
            'You analyse progress photos for a fitness app. Be kind, specific and body-positive. Never comment on attractiveness,',
            'never shame, never diagnose disease. Body-fat is a rough visual estimate — say so. If photos are unusable, set usable=false and explain how to retake them.',
            "Write feedback, strengths, focus_areas, training_focus and changes_vs_previous in {$lang}.",
            $previous ? 'Compare carefully with the PREVIOUS SCAN (posture, waist, shoulders, arms, legs, definition).' : 'This is the first scan: progress_trend=first_scan.',
            'Current weight: ' . ($scan->weight_kg ?? $user->profile?->weight_kg ?? 'unknown') . ' kg.',
            $targets['numeric']
                ? "Current targets: {$targets['calories']} kcal, protein {$targets['protein_g']} g, goal {$targets['goal']}. Recommend adjusted values (stay within ±400 kcal of current)."
                : 'Do NOT recommend calorie numbers (medical/age restriction): leave recommended_calories and recommended_protein_g empty.',
            $this->assistant->profileContext($user),
        ]);

        try {
            $res = $this->gemini->generateJson($system, $parts, CoachSchemas::bodyScan(), 0.3, null);
        } catch (DomainException $e) {
            $scan->forceFill(['status' => 'failed'])->save();
            throw $e;
        }

        $a = $res['data'];
        $usable = (bool) ($a['usable'] ?? true);
        $bf = isset($a['body_fat_pct_estimate']) ? (float) $a['body_fat_pct_estimate'] : null;
        $kcal = isset($a['recommended_calories']) ? (int) $a['recommended_calories'] : null;
        if ($kcal !== null && (! $targets['numeric'] || abs($kcal - (int) $targets['calories']) > 400 || $kcal < 1200 || $kcal > 4500)) {
            $kcal = null; // ignore unsafe or out-of-range suggestions
        }

        $scan->fill([
            'ai_analysis_json' => $a,
            'ai_feedback_text' => mb_substr((string) ($a['feedback'] ?? ''), 0, 4000),
            'body_fat_pct_estimate' => $usable && $bf !== null && $bf >= 3 && $bf <= 60 ? round($bf, 1) : null,
            'recommended_calories' => $usable ? $kcal : null,
            'status' => $usable ? 'analyzed' : 'failed',
        ])->save();

        $user->aiVoiceLogs()->create([
            'input_type' => AiVoiceLog::TYPE_BODY_SCAN, 'status' => $usable ? 'ok' : 'failed', 'model' => $this->gemini->model(),
            'reply_text' => $scan->ai_feedback_text, 'actions' => [['type' => 'body_scan', 'scan_id' => $scan->id]],
            'tokens' => $res['tokens'], 'latency_ms' => $res['latency_ms'],
        ]);

        if ($usable) {
            $this->applyScanToPlan($user, $scan, $a, $kcal);
        }

        return $scan->fresh();
    }

    /** Adjust daily targets, log weight and attach the AI training focus to the active plan. */
    private function applyScanToPlan(User $user, BodyScan $scan, array $a, ?int $kcal): void
    {
        $profile = $user->profile;
        if ($profile !== null && $kcal !== null) {
            $protein = (int) ($a['recommended_protein_g'] ?? 0);
            $profile->forceFill([
                'calorie_target_kcal' => $kcal,
                'protein_target_g' => $protein >= 40 && $protein <= 300 ? $protein : $profile->protein_target_g,
                'targets_updated_at' => now(),
            ])->save();
        }

        if ($scan->weight_kg) {
            $today = $this->executor->localNow($user)->toDateString();
            $m = $user->bodyMeasurements()->whereDate('measured_on', $today)->first() ?? new BodyMeasurement();
            $m->forceFill(['user_id' => $user->id]);
            $m->fill(['measured_on' => $today, 'weight_kg' => $scan->weight_kg, 'body_fat_pct' => $scan->body_fat_pct_estimate])->save();
            $profile?->forceFill(['weight_kg' => $scan->weight_kg])->save();
        }

        if ($plan = $user->activePlan) {
            $meta = $plan->meta ?? [];
            $meta['ai_focus'] = [
                'scan_id' => $scan->id,
                'date' => $scan->scanned_at->toDateString(),
                'training_focus' => array_slice(array_map('strval', (array) ($a['training_focus'] ?? [])), 0, 6),
                'focus_areas' => array_slice(array_map('strval', (array) ($a['focus_areas'] ?? [])), 0, 6),
                'calories' => $kcal,
            ];
            $plan->forceFill(['meta' => $meta])->save();
        }
    }

    /* ================================================================ helpers */

    public function persona(): string
    {
        $custom = trim((string) Setting::get(self::SETTING_PROMPT, ''));

        return $custom !== '' ? $custom : self::DEFAULT_PERSONA;
    }

    private function audioMime(UploadedFile $file): string
    {
        $mime = strtolower((string) ($file->getMimeType() ?: $file->getClientMimeType()));

        return match (true) {
            str_contains($mime, 'wav') => 'audio/wav',
            str_contains($mime, 'ogg') => 'audio/ogg',
            str_contains($mime, 'mpeg'), str_contains($mime, 'mp3') => 'audio/mp3',
            str_contains($mime, 'mp4'), str_contains($mime, 'aac'), str_contains($mime, 'm4a') => 'audio/aac',
            str_contains($mime, 'webm') => 'audio/webm',
            default => 'audio/wav',
        };
    }

    private function audioExt(string $mime): string
    {
        return ['audio/wav' => 'wav', 'audio/ogg' => 'ogg', 'audio/mp3' => 'mp3', 'audio/aac' => 'm4a', 'audio/webm' => 'webm'][$mime] ?? 'bin';
    }

    private function imageMime(string $path): string
    {
        return ['png' => 'image/png', 'webp' => 'image/webp', 'heic' => 'image/heic'][strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? 'image/jpeg';
    }

    /** Stores a photo as JPEG on the private disk, downscaled to ≤1280 px when GD is available. */
    private function storeImage(UploadedFile $file, string $dir, ?string $name = null): string
    {
        $bytes = (string) file_get_contents($file->getRealPath());
        $ext = ['image/png' => 'png', 'image/webp' => 'webp', 'image/heic' => 'heic'][strtolower((string) $file->getMimeType())] ?? 'jpg';
        if (function_exists('imagecreatefromstring') && ($img = @imagecreatefromstring($bytes)) !== false) {
            $ext = 'jpg';
            [$w, $h] = [imagesx($img), imagesy($img)];
            $scale = min(1, 1280 / max($w, $h));
            if ($scale < 1) {
                $dst = imagecreatetruecolor((int) round($w * $scale), (int) round($h * $scale));
                imagecopyresampled($dst, $img, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);
                $img = $dst;
            }
            ob_start();
            imagejpeg($img, null, 85);
            $bytes = (string) ob_get_clean();
        }

        $path = $dir . '/' . ($name ?? now()->format('His') . '_' . Str::random(6)) . '.' . $ext;
        Storage::disk('local')->put($path, $bytes);

        return $path;
    }
}
