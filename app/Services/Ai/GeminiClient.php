<?php

declare(strict_types=1);

namespace App\Services\Ai;

use DomainException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Thin Gemini REST client for multimodal prompts (text + inline audio / images) with
 * Structured Output (responseMimeType=application/json + responseSchema).
 * Every failure becomes a DomainException carrying a translation key, so pages never break.
 */
final class GeminiClient
{
    public function isConfigured(): bool
    {
        return filled(config('services.gemini.key'));
    }

    public function model(): string
    {
        return (string) config('services.gemini.model', 'gemini-2.5-flash');
    }

    /** Inline binary part (audio/wav, image/jpeg …). Gemini accepts up to ~20 MB per request inline. */
    public static function inline(string $mime, string $bytes): array
    {
        return ['inline_data' => ['mime_type' => $mime, 'data' => base64_encode($bytes)]];
    }

    public static function text(string $text): array
    {
        return ['text' => $text];
    }

    /**
     * @param  list<array<string, mixed>>  $parts
     * @param  array<string, mixed>  $schema  Gemini (OpenAPI-subset) response schema
     * @return array{data: array<string, mixed>, tokens: int|null, latency_ms: int}
     */
    public function generateJson(string $system, array $parts, array $schema, float $temperature = 0.4, ?int $thinkingBudget = 0): array
    {
        if (! $this->isConfigured()) {
            throw new DomainException('ai.errors.not_configured');
        }

        $config = [
            'temperature' => $temperature,
            'maxOutputTokens' => 4096,
            'responseMimeType' => 'application/json',
            'responseSchema' => $schema,
        ];
        if ($thinkingBudget !== null && str_contains($this->model(), '2.5')) {
            $config['thinkingConfig'] = ['thinkingBudget' => $thinkingBudget];
        }

        $started = microtime(true);
        try {
            $response = Http::timeout((int) config('services.gemini.timeout', 60))
                ->withHeaders(['x-goog-api-key' => (string) config('services.gemini.key')])
                ->post(rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com'), '/') . "/v1beta/models/{$this->model()}:generateContent", [
                    'system_instruction' => ['parts' => [['text' => $system]]],
                    'contents' => [['role' => 'user', 'parts' => $parts]],
                    'generationConfig' => $config,
                ]);
        } catch (Throwable $e) {
            Log::warning('gemini.connection_failed', ['error' => $e->getMessage()]);
            throw new DomainException('ai.errors.unreachable');
        }
        $latency = (int) round((microtime(true) - $started) * 1000);

        if (! $response->successful()) {
            Log::warning('gemini.http_error', ['status' => $response->status(), 'error' => $response->json('error.message')]);
            throw new DomainException(match (true) {
                in_array($response->status(), [400, 401, 403], true) && str_contains(strtolower((string) $response->json('error.message')), 'key') => 'ai.errors.bad_key',
                $response->status() === 429 => 'ai.errors.quota',
                $response->status() === 413 => 'ai.errors.too_large',
                default => 'ai.errors.unavailable',
            });
        }

        if ($response->json('promptFeedback.blockReason') || $response->json('candidates.0.finishReason') === 'SAFETY') {
            throw new DomainException('ai.errors.blocked');
        }

        $raw = (string) collect($response->json('candidates.0.content.parts', []))->pluck('text')->implode('');
        $data = json_decode($this->stripFences($raw), true);
        if (! is_array($data)) {
            Log::warning('gemini.bad_json', ['raw' => mb_substr($raw, 0, 500)]);
            throw new DomainException('ai.errors.unavailable');
        }

        return ['data' => $data, 'tokens' => $response->json('usageMetadata.totalTokenCount'), 'latency_ms' => $latency];
    }

    private function stripFences(string $raw): string
    {
        $raw = trim($raw);

        return (string) preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $raw);
    }
}
