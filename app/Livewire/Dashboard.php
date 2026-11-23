<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\PlanStatus;
use App\Livewire\Concerns\InteractsWithUser;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
final class Dashboard extends Component
{
    use InteractsWithUser;

    public function markRead(string $id): void
    {
        $this->user()->unreadNotifications()->whereKey($id)->update(['read_at' => now()]);
    }

    public function markAllRead(): void
    {
        $this->user()->unreadNotifications()->update(['read_at' => now()]);
    }

    public function render(): View
    {
        $user = $this->user()->load(['profile', 'primaryGoal', 'latestScreening']);
        $now = $this->localNow();

        $plan = $user->workoutPlans()
            ->whereIn('status', [PlanStatus::Active->value, PlanStatus::Suspended->value])
            ->latest('id')
            ->first();

        $today = $plan?->status === PlanStatus::Active
            ? $plan->days()->with(['items.exercise'])->where('day_of_week', $now->dayOfWeekIso)->first()
            : null;

        $loggedToday = $today !== null && $user->workoutLogs()
            ->where('plan_day_id', $today->id)
            ->where('performed_on', $now->toDateString())
            ->exists();

        $screening = $user->latestScreening;
        $screeningState = match (true) {
            $screening === null => 'missing',
            $screening->blocksAutoPrescription() => 'referral',
            $screening->isExpired() => 'expired',
            default => 'ok',
        };

        return view('livewire.dashboard', [
            'user' => $user,
            'plan' => $plan,
            'today' => $today,
            'loggedToday' => $loggedToday,
            'screening' => $screening,
            'screeningState' => $screeningState,
            'notifications' => $user->unreadNotifications()->latest()->limit(5)->get(),
        ])->title(__('app.nav.dashboard'));
    }
}
