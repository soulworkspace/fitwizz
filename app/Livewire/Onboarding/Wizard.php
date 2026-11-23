<?php

declare(strict_types=1);

namespace App\Livewire\Onboarding;

use App\Actions\Onboarding\CompleteOnboarding;
use App\Actions\Plan\GenerateStarterPlan;
use App\Enums\GoalType;
use App\Exceptions\EntitlementException;
use App\Exceptions\SafetyGateException;
use App\Livewire\Concerns\InteractsWithUser;
use App\Livewire\Forms\PreferenceForm;
use App\Livewire\Forms\ProfileForm;
use App\Livewire\Forms\SafetyForm;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
final class Wizard extends Component
{
    use InteractsWithUser;

    public const STEPS = 4;

    public int $step = 1;

    public string $goal = 'general_fitness';

    public ProfileForm $profile;

    public PreferenceForm $prefs;

    public SafetyForm $safety;

    public function mount(): void
    {
        $user = $this->user()->load(['profile', 'preference', 'primaryGoal', 'latestScreening']);

        $this->profile->fillFrom($user->profile);
        $this->prefs->fillFrom($user->preference);
        $this->safety->fillFrom($user->latestScreening);
        $this->goal = $user->primaryGoal?->type->value ?? GoalType::GeneralFitness->value;
    }

    public function next(): void
    {
        $this->validateStep($this->step);
        $this->step = min(self::STEPS, $this->step + 1);
    }

    public function back(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    public function finish(CompleteOnboarding $complete, GenerateStarterPlan $generate): void
    {
        // Re-validate every step; jump back to the first invalid one.
        foreach (range(1, self::STEPS) as $step) {
            try {
                $this->validateStep($step);
            } catch (ValidationException $e) {
                $this->step = $step;
                throw $e;
            }
        }

        $user = $this->user();
        $screening = $complete->execute(
            $user,
            $this->profile->payload(),
            GoalType::from($this->goal),
            $this->prefs->payload(),
            $this->safety->payload(),
        );

        if ($screening->blocksAutoPrescription()) {
            session()->flash('warning', __('safety.gate.referral_required'));
            $this->redirectRoute('member.dashboard', navigate: true);

            return;
        }

        try {
            $generate->execute($user->fresh());
            session()->flash('success', __('app.plan.generated'));
            $this->redirectRoute('member.plan', navigate: true);
        } catch (SafetyGateException|EntitlementException $e) {
            session()->flash('warning', __($e->translationKey()));
            $this->redirectRoute('member.dashboard', navigate: true);
        } catch (LockTimeoutException) {
            $this->toast(__('app.errors.busy'), 'error');
        }
    }

    private function validateStep(int $step): void
    {
        match ($step) {
            1 => $this->profile->validate(),
            2 => $this->validate(['goal' => ['required', Rule::enum(GoalType::class)]]),
            3 => $this->prefs->validate(),
            4 => $this->safety->validate(),
            default => null,
        };
    }

    public function render(): View
    {
        return view('livewire.onboarding.wizard')->title(__('app.onboarding.title'));
    }
}
