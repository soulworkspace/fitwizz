<?php

declare(strict_types=1);

namespace App\Services\Assistant;

use App\Models\AiChatMessage;
use App\Models\User;
use BackedEnum;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * AI fitness & nutrition coach (Gemini or OpenAI, see config/services.php `assistant`).
 * Every call is grounded in the member's own profile, goal, safety screen and active plan.
 */
final class FitnessAssistant
{
    /** Previous turns sent back as context. */
    private const HISTORY_TURNS = 12;

    public function provider(): string
    {
        return (string) config('services.assistant.provider', 'gemini');
    }

    public function isConfigured(): bool
    {
        return filled($this->provider() === 'openai' ? config('services.openai.key') : config('services.gemini.key'));
    }

    /** @return array{text: string, tokens: int|null} */
    public function reply(User $user, string $question): array
    {
        if (! $this->isConfigured()) {
            throw new DomainException('pro.assistant.errors.not_configured');
        }

        $system = $this->systemPrompt($user);
        $history = $user->aiChatMessages()->latest('id')->limit(self::HISTORY_TURNS)->get()->reverse()->values();

        try {
            return $this->provider() === 'openai'
                ? $this->openAi($system, $history, $question)
                : $this->gemini($system, $history, $question);
        } catch (DomainException $e) {
            throw $e;
        } catch (Throwable $e) {
            // Network / DNS / TLS / timeout: never break the page, just report "unavailable".
            Log::warning('assistant.connection_failed', ['provider' => $this->provider(), 'error' => $e->getMessage()]);
            throw new DomainException('pro.assistant.errors.unavailable');
        }
    }

    public function systemPrompt(User $user): string
    {
        $locale = app()->getLocale() === 'ar' ? 'Arabic (Modern Standard, simple wording; Algerian context welcome)' : 'English';

        return implode("\n", [
            'You are "FITWIZZ Coach", the in-app fitness & nutrition assistant of the FITWIZZ platform.',
            "Answer in {$locale} unless the member writes in another language — then match it.",
            'Be practical, short (max ~180 words), structured with bullets when useful, and encouraging.',
            'Scope: exercise technique & substitutions, adjusting the current plan, recovery, hydration, sleep, food alternatives (prefer foods common in Algeria/North Africa), general sports questions.',
            'Safety rules: you are NOT a doctor. Never diagnose, never prescribe medication or doses of supplements beyond label guidance.',
            'Respect the contraindications and risk level below: never suggest a movement that conflicts with them.',
            'If the member reports chest pain, fainting, severe shortness of breath, very high blood pressure (≥180/120) or acute injury, tell them to stop and seek medical help immediately.',
            'Do not invent data about the member; use only the profile below. If something is missing, ask one short question.',
            '',
            '## Member profile (private, do not repeat verbatim)',
            $this->profileContext($user),
        ]);
    }

    private function profileContext(User $user): string
    {
        $user->loadMissing(['profile', 'preference', 'primaryGoal', 'latestScreening', 'activePlan.days.items.exercise']);
        $lines = [];

        if ($p = $user->profile) {
            $lines[] = sprintf(
                '- Age: %s | Sex: %s | Height: %s cm | Weight: %s kg | BMI: %s',
                $p->birth_date ? $p->age() : '?',
                $this->v($p->sex) ?? '?',
                $p->height_cm ?? '?',
                $p->weight_kg ?? '?',
                ($p->height_cm && $p->weight_kg) ? $p->bmi() : '?',
            );
            $lines[] = '- Experience: ' . ($this->v($p->experience_level) ?? '?') . ' | Activity: ' . ($this->v($p->activity_level) ?? '?')
                . ' | Trains at: ' . ($this->v($p->training_location) ?? '?');
            $equipment = collect($p->equipment ?? [])->map(fn ($e) => $this->v($e))->filter()->implode(', ');
            $lines[] = '- Equipment: ' . ($equipment !== '' ? $equipment : 'bodyweight only');
        }

        if ($g = $user->primaryGoal) {
            $lines[] = '- Primary goal: ' . $this->v($g->type);
        }

        if ($pref = $user->preference) {
            $lines[] = '- Diet: ' . ($this->v($pref->diet_type) ?? '?') . ' | Budget: ' . ($this->v($pref->budget) ?? '?')
                . ' | Allergies: ' . $this->listOf($pref->allergies) . ' | Avoids: ' . $this->listOf($pref->avoided_foods);
        }

        if ($s = $user->latestScreening) {
            $lines[] = '- Safety risk level: ' . $this->v($s->risk_level) . ' | Avoid tags: ' . $this->listOf($s->contraindications);
        }

        $bp = $user->bloodPressureReadings()->latest('measured_at')->first();
        if ($bp) {
            $lines[] = "- Last blood pressure: {$bp->systolic}/{$bp->diastolic} ({$bp->category})";
        }
        $sleep = $user->sleepLogs()->latest('slept_on')->first();
        if ($sleep) {
            $lines[] = "- Last sleep: {$sleep->hours} h, quality {$sleep->quality}/5, recovery {$sleep->recovery}/5";
        }

        if ($plan = $user->activePlan) {
            $lines[] = '- Active plan: split ' . ($this->v($plan->split) ?? '?') . ', ' . $plan->days->count() . ' days';
            foreach ($plan->days->sortBy('day_of_week') as $day) {
                $names = $day->items->map(fn ($i) => $i->exercise?->name_en)->filter()->take(8)->implode(', ');
                $lines[] = "  • Day {$day->day_of_week} (" . ($this->v($day->type) ?? '') . '): ' . ($names !== '' ? $names : 'rest/cardio');
            }
        } else {
            $lines[] = '- No active workout plan.';
        }

        return implode("\n", $lines);
    }

    /** @param Collection<int, AiChatMessage> $history  @return array{text: string, tokens: int|null} */
    private function gemini(string $system, Collection $history, string $question): array
    {
        $contents = $history->map(fn (AiChatMessage $m) => [
            'role' => $m->role === AiChatMessage::ROLE_ASSISTANT ? 'model' : 'user',
            'parts' => [['text' => $m->content]],
        ])->all();
        $contents[] = ['role' => 'user', 'parts' => [['text' => $question]]];

        $model = (string) config('services.gemini.model', 'gemini-2.5-flash');
        $response = Http::timeout(45)
            ->withHeaders(['x-goog-api-key' => (string) config('services.gemini.key')])
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'system_instruction' => ['parts' => [['text' => $system]]],
                'contents' => $contents,
                'generationConfig' => ['temperature' => 0.6, 'maxOutputTokens' => 1024],
            ]);

        $text = (string) collect($response->json('candidates.0.content.parts', []))->pluck('text')->implode('');
        if (! $response->successful() || trim($text) === '') {
            Log::warning('assistant.gemini_failed', ['status' => $response->status(), 'error' => $response->json('error.message')]);
            throw new DomainException(in_array($response->status(), [400, 401, 403], true)
                ? 'pro.assistant.errors.bad_key'
                : 'pro.assistant.errors.unavailable');
        }

        return ['text' => trim($text), 'tokens' => $response->json('usageMetadata.totalTokenCount')];
    }

    /** @param Collection<int, AiChatMessage> $history  @return array{text: string, tokens: int|null} */
    private function openAi(string $system, Collection $history, string $question): array
    {
        $messages = [['role' => 'system', 'content' => $system]];
        foreach ($history as $m) {
            $messages[] = ['role' => $m->role, 'content' => $m->content];
        }
        $messages[] = ['role' => 'user', 'content' => $question];

        $response = Http::timeout(45)
            ->withToken((string) config('services.openai.key'))
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => (string) config('services.openai.model', 'gpt-4o-mini'),
                'messages' => $messages,
                'temperature' => 0.6,
                'max_tokens' => 800,
            ]);

        $text = (string) $response->json('choices.0.message.content', '');
        if (! $response->successful() || trim($text) === '') {
            Log::warning('assistant.openai_failed', ['status' => $response->status(), 'error' => $response->json('error.message')]);
            throw new DomainException('pro.assistant.errors.unavailable');
        }

        return ['text' => trim($text), 'tokens' => $response->json('usage.total_tokens')];
    }

    private function v(mixed $value): ?string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return $value === null || $value === '' ? null : (is_scalar($value) ? (string) $value : null);
    }

    private function listOf(mixed $value): string
    {
        if ($value === null || $value === '' || $value === []) {
            return 'none';
        }
        $items = is_iterable($value) ? collect($value)->map(fn ($x) => $this->v($x))->filter()->all() : [(string) $value];

        return $items === [] ? 'none' : implode(', ', $items);
    }
}
