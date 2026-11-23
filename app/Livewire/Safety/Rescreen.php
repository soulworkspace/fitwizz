<?php

declare(strict_types=1);

namespace App\Livewire\Safety;

use App\Actions\Safety\SubmitSafetyScreening;
use App\Enums\PlanStatus;
use App\Enums\RiskLevel;
use App\Livewire\Concerns\InteractsWithUser;
use App\Livewire\Forms\SafetyForm;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
final class Rescreen extends Component
{
    use InteractsWithUser;

    public SafetyForm $safety;

    public function mount(): void
    {
        $this->safety->fillFrom($this->user()->load('latestScreening')->latestScreening);
    }

    public function submit(SubmitSafetyScreening $submit): void
    {
        $user = $this->user()->load('profile');
        $screening = $submit->execute($user, $this->safety->payload());

        if ($screening->risk_level === RiskLevel::Referral) {
            session()->flash('warning', __('safety.gate.referral_required'));
        } elseif ($user->workoutPlans()->where('status', PlanStatus::Suspended->value)->exists()) {
            session()->flash('warning', __('app.safety.plan_suspended'));
        } else {
            session()->flash('success', __('app.safety.saved'));
        }

        $this->redirectRoute('member.dashboard', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.safety.rescreen', [
            'current' => $this->user()->latestScreening,
        ])->title(__('app.nav.safety'));
    }
}
