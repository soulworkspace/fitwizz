<?php

declare(strict_types=1);

namespace App\Livewire\Plan;

use App\Actions\Plan\GenerateStarterPlan;
use App\Enums\PlanStatus;
use App\Exceptions\EntitlementException;
use App\Exceptions\SafetyGateException;
use App\Livewire\Concerns\InteractsWithUser;
use App\Models\WorkoutPlan;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
final class Show extends Component
{
    use InteractsWithUser;

    #[Computed]
    public function plan(): ?WorkoutPlan
    {
        return $this->user()->workoutPlans()
            ->whereIn('status', [PlanStatus::Active->value, PlanStatus::Suspended->value])
            ->withFullGraph()
            ->latest('id')
            ->first();
    }

    public function regenerate(GenerateStarterPlan $generate): void
    {
        try {
            $generate->execute($this->user());
            unset($this->plan);
            $this->toast(__('app.plan.generated'));
        } catch (SafetyGateException|EntitlementException $e) {
            $this->toast(__($e->translationKey()), 'error');
        } catch (LockTimeoutException) {
            $this->toast(__('app.errors.busy'), 'error');
        }
    }

    public function render(): View
    {
        return view('livewire.plan.show', [
            'plan' => $this->plan,
            'todayIso' => $this->localNow()->dayOfWeekIso,
        ])->title(__('app.nav.plan'));
    }
}
