<?php

declare(strict_types=1);

namespace App\Livewire\Coach;

use App\Livewire\Concerns\InteractsWithUser;
use App\Models\CoachProfile;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Coach / gym portal: only members who granted consent are visible, limited to the granted scopes. */
#[Layout('layouts.app')]
final class Dashboard extends Component
{
    use InteractsWithUser;

    public function render(): View
    {
        $links = $this->user()->clientLinks()->active()
            ->with([
                'client' => fn ($q) => $q->select('id', 'name')->withMax('workoutLogs', 'performed_on'),
                'client.activePlan',
                'client.latestScreening',
            ])
            ->latest('consent_granted_at')
            ->get();

        return view('livewire.coach.dashboard', [
            'links' => $links,
            'code' => CoachProfile::forCoach($this->user())->code,
        ])->title(__('app.coach.dashboard'));
    }
}
