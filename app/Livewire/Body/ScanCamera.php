<?php

declare(strict_types=1);

namespace App\Livewire\Body;

use App\Livewire\Concerns\InteractsWithUser;
use App\Models\BodyScan;
use App\Services\Ai\GeminiMultimodalCoachService;
use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** Voice-guided camera body scan (front / side / back) analysed and compared with the previous scan by Gemini Vision. */
#[Layout('layouts.app')]
final class ScanCamera extends Component
{
    use InteractsWithUser;
    use WithFileUploads;

    /** @var TemporaryUploadedFile|null */
    public $front = null;

    /** @var TemporaryUploadedFile|null */
    public $side = null;

    /** @var TemporaryUploadedFile|null */
    public $back = null;

    public ?float $weight = null;

    public bool $consent = false;

    #[Locked]
    public ?int $resultId = null;

    public function mount(): void
    {
        $this->weight = $this->user()->loadMissing('profile')->profile?->weight_kg;
    }

    public function analyze(GeminiMultimodalCoachService $coach): void
    {
        $rule = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'];
        $this->validate([
            'front' => ['required', ...array_slice($rule, 1)],
            'side' => ['required', ...array_slice($rule, 1)],
            'back' => $rule,
            'weight' => ['nullable', 'numeric', 'between:25,350'],
            'consent' => ['accepted'],
        ], [], [
            'front' => __('ai.scan.views.front'), 'side' => __('ai.scan.views.side'), 'back' => __('ai.scan.views.back'),
            'weight' => __('ai.scan.weight'), 'consent' => __('ai.scan.consent_short'),
        ]);

        try {
            $scan = $coach->analyzeBodyScan($this->user(), array_filter(['front' => $this->front, 'side' => $this->side, 'back' => $this->back]), $this->weight);
        } catch (DomainException $e) {
            $this->toast(__($e->getMessage()), 'error');
            $this->dispatch('voice-coach-reply', text: __($e->getMessage()), lang: app()->getLocale(), navigate: null, error: true);

            return;
        }

        $this->reset('front', 'side', 'back');
        $this->resultId = $scan->id;

        if ($scan->status === 'analyzed') {
            $this->toast(__('ai.scan.done'));
            $this->dispatch('voice-coach-reply', text: (string) $scan->ai_feedback_text, lang: app()->getLocale(), navigate: null);
        } else {
            $this->toast(__('ai.scan.unusable'), 'error');
        }
    }

    public function show(int $id): void
    {
        $this->resultId = $this->user()->bodyScans()->whereKey($id)->value('id');
    }

    public function newScan(): void
    {
        $this->reset('front', 'side', 'back', 'resultId', 'consent');
    }

    public function render(): View
    {
        $user = $this->user();
        $coach = app(GeminiMultimodalCoachService::class);
        $result = $this->resultId ? BodyScan::query()->where('user_id', $user->id)->find($this->resultId) : null;

        return view('livewire.body.scan-camera', [
            'result' => $result,
            'previous' => $result?->previous(),
            'history' => $user->bodyScans()->latest('scanned_at')->limit(12)->get(),
            'canScan' => $coach->canScan($user),
            'isMinor' => (bool) $user->profile?->isMinor(),
            'configured' => $coach->isConfigured(),
        ])->title(__('ai.scan.title'));
    }
}
