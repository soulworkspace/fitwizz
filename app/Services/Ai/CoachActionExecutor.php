<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\AiVoiceLog;
use App\Models\BloodPressureReading;
use App\Models\BodyMeasurement;
use App\Models\Exercise;
use App\Models\MealLog;
use App\Models\SetLog;
use App\Models\SleepLog;
use App\Models\User;
use App\Models\WorkoutLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Executes the structured actions returned by Gemini — the ONLY place where AI output touches the
 * database. Every value is validated and clamped to plausible human ranges; anything out of range is
 * skipped and reported back instead of being saved.
 */
final class CoachActionExecutor
{
    /** Voice page keys → route names. */
    public const PAGES = [
        'dashboard' => 'member.dashboard', 'plan' => 'member.plan', 'progress' => 'member.progress',
        'exercises' => 'member.exercises', 'nutrition' => 'member.nutrition', 'body_scan' => 'member.body-scan',
        'health' => 'member.health', 'assistant' => 'member.assistant', 'coach' => 'member.coach', 'chat' => 'member.chat',
        'reports' => 'member.reports', 'reminders' => 'member.reminders', 'settings' => 'member.settings',
        'upgrade' => 'member.upgrade', 'learn' => 'member.learn', 'safety' => 'member.safety',
    ];

    /**
     * @param  list<array<string, mixed>>  $actions
     * @return array{results: list<array{type: string, ok: bool, label: string}>, navigate: ?string, alerts: list<string>}
     */
    public function execute(User $user, array $actions, AiVoiceLog $log): array
    {
        $results = [];
        $navigate = null;
        $alerts = [];
        $now = $this->localNow($user);

        DB::transaction(function () use ($user, $actions, $log, $now, &$results, &$navigate, &$alerts): void {
            foreach (array_slice($actions, 0, 8) as $action) {
                $type = (string) ($action['type'] ?? '');
                match ($type) {
                    'log_meal' => $results[] = $this->meal($user, (array) ($action['meal'] ?? []), $log, $now),
                    'log_biometrics' => array_push($results, ...$this->biometrics($user, (array) ($action['biometrics'] ?? []), $now, $alerts)),
                    'log_workout' => $results[] = $this->workout($user, (array) ($action['workout'] ?? []), $now),
                    'navigate_to' => $navigate = $this->navigate($user, (string) ($action['navigate']['page'] ?? ''), $now),
                    default => null,
                };
            }
        });

        if ($navigate !== null) {
            $results[] = ['type' => 'navigate', 'ok' => true, 'label' => __('ai.saved.navigate')];
        }

        return ['results' => array_values(array_filter($results)), 'navigate' => $navigate, 'alerts' => $alerts];
    }

    /* ----------------------------------------------------------------- meals */

    /** @param array<string, mixed> $m */
    public function meal(User $user, array $m, ?AiVoiceLog $log, CarbonImmutable $now, string $source = 'voice', ?string $imagePath = null, ?string $advice = null): ?array
    {
        $description = trim((string) ($m['description'] ?? ''));
        $calories = (int) round((float) ($m['calories'] ?? 0));
        if ($description === '' || $calories < 0 || $calories > 5000) {
            return ['type' => 'log_meal', 'ok' => false, 'label' => __('ai.saved.meal_invalid')];
        }

        $type = in_array($m['meal_type'] ?? null, MealLog::TYPES, true) ? $m['meal_type'] : MealLog::typeForHour($now->hour);
        $meal = new MealLog();
        $meal->forceFill(['user_id' => $user->id]);
        $meal->fill([
            'ai_voice_log_id' => $log?->id,
            'meal_type' => $type,
            'description' => mb_substr($description, 0, 1000),
            'voice_audio_path' => $source === 'voice' ? $log?->audio_path : null,
            'meal_image_path' => $imagePath,
            'calories' => $calories,
            'protein_g' => $this->clamp($m['protein_g'] ?? 0, 0, 400) ?? 0,
            'carbs_g' => $this->clamp($m['carbs_g'] ?? 0, 0, 800) ?? 0,
            'fats_g' => $this->clamp($m['fats_g'] ?? 0, 0, 400) ?? 0,
            'items' => array_slice(array_values(array_filter((array) ($m['items'] ?? []), 'is_array')), 0, 20),
            'confidence' => in_array($m['confidence'] ?? null, ['low', 'medium', 'high'], true) ? $m['confidence'] : null,
            'source' => $source,
            'ai_advice' => $advice ? mb_substr($advice, 0, 1000) : null,
            'logged_at' => $now->setTimezone(config('app.timezone')),
        ])->save();

        return ['type' => 'log_meal', 'ok' => true, 'label' => __('ai.saved.meal', ['kcal' => $calories, 'p' => round($meal->protein_g)]), 'id' => $meal->id];
    }

    /* ------------------------------------------------------------- biometrics */

    /**
     * @param  array<string, mixed>  $b
     * @param  list<string>  $alerts
     * @return list<array{type: string, ok: bool, label: string}>
     */
    private function biometrics(User $user, array $b, CarbonImmutable $now, array &$alerts): array
    {
        $out = [];
        $today = $now->toDateString();

        if (isset($b['water_ml']) && $b['water_ml'] !== null) {
            $ml = (int) $b['water_ml'];
            if ($ml >= 50 && $ml <= 5000) {
                $user->waterIntakes()->create(['consumed_on' => $today, 'amount_ml' => $ml]);
                $out[] = ['type' => 'water', 'ok' => true, 'label' => __('ai.saved.water', ['ml' => $ml])];
            } else {
                $out[] = ['type' => 'water', 'ok' => false, 'label' => __('ai.saved.water_invalid')];
            }
        }

        if (isset($b['sleep_hours']) && $b['sleep_hours'] !== null) {
            $h = (float) $b['sleep_hours'];
            if ($h > 0 && $h <= 16) {
                $log = $user->sleepLogs()->whereDate('slept_on', $today)->first() ?? new SleepLog();
                $log->forceFill(['user_id' => $user->id]);
                $q = (int) ($b['sleep_quality'] ?? 0);
                $log->fill([
                    'slept_on' => $today,
                    'hours' => round($h, 2),
                    'quality' => $q >= 1 && $q <= 5 ? $q : ($log->quality ?: 3),
                    'recovery' => $log->recovery ?: 3,
                ])->save();
                $out[] = ['type' => 'sleep', 'ok' => true, 'label' => __('ai.saved.sleep', ['h' => round($h, 1)])];
            } else {
                $out[] = ['type' => 'sleep', 'ok' => false, 'label' => __('ai.saved.sleep_invalid')];
            }
        }

        if (! empty($b['systolic']) && ! empty($b['diastolic'])) {
            [$sys, $dia] = [(int) $b['systolic'], (int) $b['diastolic']];
            // Algerian/French habit: "12/8" (cmHg) → 120/80 mmHg.
            if ($sys < 30 && $dia < 20) {
                [$sys, $dia] = [$sys * 10, $dia * 10];
            }
            if ($sys >= 60 && $sys <= 260 && $dia >= 30 && $dia <= 180 && $dia < $sys) {
                $pulse = (int) ($b['pulse'] ?? 0);
                $r = $user->bloodPressureReadings()->create([
                    'systolic' => $sys, 'diastolic' => $dia, 'pulse' => $pulse >= 30 && $pulse <= 220 ? $pulse : null,
                    'measured_at' => now(), 'note' => 'voice',
                ]);
                $out[] = ['type' => 'blood_pressure', 'ok' => true, 'label' => __('ai.saved.bp', ['v' => "{$sys}/{$dia}"])];
                if ($r->isAlert()) {
                    $alerts[] = __('pro.health.bp_alert.' . $r->category);
                }
            } else {
                $out[] = ['type' => 'blood_pressure', 'ok' => false, 'label' => __('ai.saved.bp_invalid')];
            }
        }

        if (isset($b['weight_kg']) && $b['weight_kg'] !== null) {
            $kg = (float) $b['weight_kg'];
            if ($kg >= 25 && $kg <= 350) {
                $m = $user->bodyMeasurements()->whereDate('measured_on', $today)->first() ?? new BodyMeasurement();
                $m->forceFill(['user_id' => $user->id]);
                $m->fill(['measured_on' => $today, 'weight_kg' => round($kg, 1)])->save();
                $user->profile?->forceFill(['weight_kg' => round($kg, 1)])->save();
                $out[] = ['type' => 'weight', 'ok' => true, 'label' => __('ai.saved.weight', ['kg' => round($kg, 1)])];
            } else {
                $out[] = ['type' => 'weight', 'ok' => false, 'label' => __('ai.saved.weight_invalid')];
            }
        }

        return $out;
    }

    /* ---------------------------------------------------------------- workout */

    /** @param array<string, mixed> $w */
    private function workout(User $user, array $w, CarbonImmutable $now): array
    {
        $today = $now->toDateString();
        $planDay = $user->activePlan?->days()->where('day_of_week', $now->dayOfWeekIso)->first();

        $log = $user->workoutLogs()->whereDate('performed_on', $today)->latest('id')->first() ?? new WorkoutLog();
        $log->forceFill(['user_id' => $user->id]);
        $rpe = (int) ($w['rpe'] ?? 0);
        $minutes = (int) ($w['duration_min'] ?? 0);
        $notes = trim(implode(' · ', array_filter([$log->notes, $w['notes'] ?? null])));
        $log->fill([
            'plan_day_id' => $log->plan_day_id ?? $planDay?->id,
            'performed_on' => $today,
            'duration_min' => $minutes > 0 && $minutes <= 600 ? $minutes : $log->duration_min,
            'rpe' => $rpe >= 1 && $rpe <= 10 ? $rpe : $log->rpe,
            'notes' => $notes !== '' ? mb_substr($notes, 0, 1000) : null,
        ])->save();

        $name = trim((string) ($w['exercise_name'] ?? ''));
        $exercise = $name !== '' ? $this->findExercise($name) : null;
        $sets = max(0, min(20, (int) ($w['sets'] ?? 0)));
        $reps = max(0, min(200, (int) ($w['reps'] ?? 0)));
        $kg = $this->clamp($w['weight_kg'] ?? null, 0, 500);

        if ($exercise !== null && ($sets > 0 || $reps > 0)) {
            $next = (int) $log->sets()->where('exercise_id', $exercise->id)->max('set_number');
            for ($i = 1; $i <= max(1, $sets); $i++) {
                $set = new SetLog();
                $set->forceFill([
                    'workout_log_id' => $log->id, 'exercise_id' => $exercise->id, 'set_number' => min(255, $next + $i),
                    'reps' => $reps ?: null, 'weight_kg' => $kg ?: null,
                ])->save();
            }

            return ['type' => 'log_workout', 'ok' => true, 'label' => __('ai.saved.workout_sets', [
                'name' => $exercise->name(), 'sets' => max(1, $sets), 'reps' => $reps ?: '—', 'kg' => $kg ?: 0,
            ])];
        }

        return ['type' => 'log_workout', 'ok' => true, 'label' => __('ai.saved.workout')];
    }

    private function findExercise(string $name): ?Exercise
    {
        $needle = mb_strtolower($name);

        return Exercise::query()->active()
            ->where(fn ($q) => $q->whereRaw('LOWER(name_en) = ?', [$needle])->orWhere('name_ar', $name))
            ->first()
            ?? Exercise::query()->active()
                ->where(fn ($q) => $q->whereRaw('LOWER(name_en) LIKE ?', ['%' . $needle . '%'])->orWhere('name_ar', 'like', '%' . $name . '%'))
                ->orderByRaw('LENGTH(name_en)')
                ->first();
    }

    /* ------------------------------------------------------------- navigation */

    private function navigate(User $user, string $page, CarbonImmutable $now): ?string
    {
        if ($page === 'workout_today') {
            $day = $user->activePlan?->days()->where('day_of_week', $now->dayOfWeekIso)->whereHas('items')->first();

            return $day ? route('member.workout.log', $day) : route('member.plan');
        }

        $route = self::PAGES[$page] ?? null;

        return $route ? route($route) : null;
    }

    /* ---------------------------------------------------------------- helpers */

    public function localNow(User $user): CarbonImmutable
    {
        $user->loadMissing('profile');

        return CarbonImmutable::now($user->profile?->timezone ?: config('app.timezone'));
    }

    private function clamp(mixed $v, float $min, float $max): ?float
    {
        if ($v === null || $v === '') {
            return null;
        }

        return round(max($min, min($max, (float) $v)), 1);
    }
}
