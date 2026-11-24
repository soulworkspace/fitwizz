<?php

declare(strict_types=1);

namespace App\Livewire\Assistant;

use App\Livewire\Concerns\InteractsWithUser;
use App\Models\AiChatMessage;
use App\Services\Assistant\FitnessAssistant;
use App\Services\Billing\Entitlements;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** AI fitness & nutrition assistant, grounded in the member's profile and active plan. */
#[Layout('layouts.app')]
final class Chat extends Component
{
    use InteractsWithUser;

    public string $question = '';

    public function ask(FitnessAssistant $assistant, Entitlements $entitlements): void
    {
        $this->validate(['question' => ['required', 'string', 'min:2', 'max:1000']], [], ['question' => __('pro.assistant.question')]);
        $user = $this->user();

        $remaining = $entitlements->assistantRemaining($user);
        if ($remaining === 0) {
            $this->addError('question', __('pro.assistant.limit_reached'));

            return;
        }

        $key = 'assistant:' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 8)) {
            $this->addError('question', __('pro.assistant.slow_down'));

            return;
        }
        RateLimiter::hit($key, 60);

        $question = trim($this->question);

        try {
            $answer = $assistant->reply($user, $question);
        } catch (DomainException $e) {
            $this->toast(__($e->getMessage()), 'error');

            return;
        }

        $user->aiChatMessages()->create(['role' => AiChatMessage::ROLE_USER, 'content' => $question, 'provider' => $assistant->provider()]);
        $user->aiChatMessages()->create([
            'role' => AiChatMessage::ROLE_ASSISTANT,
            'content' => $answer['text'],
            'provider' => $assistant->provider(),
            'tokens' => $answer['tokens'],
        ]);

        $this->reset('question');
        $this->dispatch('assistant-scroll');
    }

    public function useSuggestion(int $i): void
    {
        $suggestions = (array) __('pro.assistant.suggestions');
        $this->question = (string) ($suggestions[$i] ?? '');
    }

    public function clear(): void
    {
        $this->user()->aiChatMessages()->delete();
        $this->toast(__('pro.assistant.cleared'));
    }

    public function render(): View
    {
        $entitlements = app(Entitlements::class);
        $assistant = app(FitnessAssistant::class);
        $user = $this->user();

        return view('livewire.assistant.chat', [
            'messages' => $user->aiChatMessages()->latest('id')->limit(60)->get()->reverse()->values(),
            'remaining' => $entitlements->assistantRemaining($user),
            'limit' => $entitlements->assistantDailyLimit($user),
            'configured' => $assistant->isConfigured(),
        ])->title(__('pro.assistant.title'));
    }
}
