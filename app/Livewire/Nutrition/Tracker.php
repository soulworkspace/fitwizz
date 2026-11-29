<?php

declare(strict_types=1);

namespace App\Livewire\Nutrition;

use App\Livewire\Concerns\InteractsWithUser;
use App\Models\MealLog;
use App\Services\Ai\GeminiMultimodalCoachService;
use App\Services\Nutrition\NutritionTargets;
use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** Daily nutrition: meals logged by voice (orb), photo or text; Gemini estimates calories & macros vs the daily target. */
#[Layout('layouts.app')]
final class Tracker extends Component
{
    use InteractsWithUser;
    use WithFileUploads;

    /** @var TemporaryUploadedFile|null */
    public $photo = null;

    public string $description = '';

    public string $mealType = '';

    public string $date = '';

    public function mount(): void
    {
        $this->date = $this->localNow()->toDateString();
    }

    #[On('ai-data-saved')]
    public function refreshFromVoice(): void
    {
        // re-render only
    }

    public function analyze(GeminiMultimodalCoachService $coach): void
    {
        $this->validate([
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'required_without:description'],
            'description' => ['nullable', 'string', 'max:1000', 'required_without:photo'],
            'mealType' => ['nullable', 'in:' . implode(',', MealLog::TYPES)],
        ], ['required_without' => __('ai.meal.need_input')], [
            'photo' => __('ai.meal.photo'), 'description' => __('ai.meal.description'),
        ]);

        try {
            $meal = $coach->analyzeMeal($this->user(), $this->photo, $this->description ?: null, $this->mealType ?: null);
        } catch (DomainException $e) {
            $this->toast(__($e->getMessage()), 'error');

            return;
        }

        $this->reset('photo', 'description', 'mealType');
        $this->date = $this->localNow()->toDateString();
        $this->toast(__('ai.meal.saved', ['kcal' => $meal->calories]));
        if ($meal->ai_advice) {
            $this->dispatch('voice-coach-reply', text: $meal->ai_advice, lang: app()->getLocale(), navigate: null);
        }
    }

    public function delete(int $id): void
    {
        $this->user()->mealLogs()->whereKey($id)->delete();
    }

    public function shiftDay(int $days): void
    {
        $d = \Carbon\CarbonImmutable::parse($this->date)->addDays(max(-1, min(1, $days)));
        if ($d->lte($this->localNow())) {
            $this->date = $d->toDateString();
        }
    }

    public function render(): View
    {
        $user = $this->user();
        $svc = app(NutritionTargets::class);

        return view('livewire.nutrition.tracker', [
            'targets' => $svc->forUser($user),
            'eaten' => $svc->consumedOn($user, $this->date),
            'meals' => $user->mealLogs()->onDay($this->date)->orderBy('logged_at')->get()->groupBy('meal_type'),
            'isToday' => $this->date === $this->localNow()->toDateString(),
            'remaining' => app(GeminiMultimodalCoachService::class)->remainingToday($user),
        ])->title(__('ai.meal.title'));
    }
}
