<?php

declare(strict_types=1);

namespace App\Livewire\Voice;

use App\Livewire\Concerns\InteractsWithUser;
use App\Models\AiVoiceLog;
use App\Services\Ai\GeminiMultimodalCoachService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Floating voice orb on every member page. The browser records the mic (MediaRecorder → 16 kHz mono WAV),
 * uploads it, Gemini transcribes + extracts structured actions, the server saves them, and the reply is
 * spoken back (Web Speech synthesis) — optionally navigating to the requested page.
 */
final class GlobalVoiceCoach extends Component
{
    use InteractsWithUser;
    use WithFileUploads;

    /** @var TemporaryUploadedFile|null */
    public $audio = null;

    public string $text = '';

    public function processAudio(GeminiMultimodalCoachService $coach, int $durationSec = 0, string $page = ''): void
    {
        $this->validate([
            'audio' => ['required', 'file', 'max:15360', 'mimetypes:audio/wav,audio/x-wav,audio/wave,audio/vnd.wave,audio/webm,video/webm,audio/ogg,audio/mpeg,audio/mp4,audio/aac,audio/x-m4a,application/octet-stream'],
        ], [], ['audio' => __('ai.voice.recording')]);

        $this->run($coach, fn () => $coach->processCommand($this->user(), $this->audio, null, $page ?: null, max(0, min(600, $durationSec))));
        $this->reset('audio');
    }

    public function sendText(GeminiMultimodalCoachService $coach, string $page = ''): void
    {
        $this->validate(['text' => ['required', 'string', 'min:2', 'max:1500']], [], ['text' => __('ai.voice.message')]);
        $text = $this->text;
        $this->reset('text');
        $this->run($coach, fn () => $coach->processCommand($this->user(), null, $text, $page ?: null));
    }

    private function run(GeminiMultimodalCoachService $coach, callable $call): void
    {
        $key = 'voice-coach:' . $this->user()->id;
        if (RateLimiter::tooManyAttempts($key, 12)) {
            $this->speakError(__('ai.errors.slow_down'));

            return;
        }
        RateLimiter::hit($key, 60);

        try {
            $out = $call();
        } catch (DomainException $e) {
            $this->speakError(__($e->getMessage()));

            return;
        }

        /** @var AiVoiceLog $log */
        $log = $out['log'];
        $saved = collect($log->results['items'] ?? [])->where('ok', true)->where('type', '!=', 'navigate')->isNotEmpty();

        $this->dispatch('voice-coach-reply',
            text: (string) $log->reply_text,
            lang: $log->transcript_lang === 'en' ? 'en' : ($log->transcript_lang === 'ar' ? 'ar' : app()->getLocale()),
            navigate: $out['navigate'],
        );
        if ($saved) {
            $this->dispatch('ai-data-saved'); // pages (health, nutrition…) refresh their numbers
        }
    }

    private function speakError(string $message): void
    {
        $this->dispatch('voice-coach-reply', text: $message, lang: app()->getLocale(), navigate: null, error: true);
    }

    public function render(): View
    {
        $coach = app(GeminiMultimodalCoachService::class);
        $user = $this->user();

        return view('livewire.voice.global-voice-coach', [
            'logs' => $user->aiVoiceLogs()
                ->whereIn('input_type', [AiVoiceLog::TYPE_VOICE, AiVoiceLog::TYPE_TEXT])
                ->where('created_at', '>=', now()->subHours(12))
                ->latest('id')->limit(6)->get()->reverse()->values(),
            'remaining' => $coach->remainingToday($user),
            'configured' => $coach->isConfigured(),
        ]);
    }
}
