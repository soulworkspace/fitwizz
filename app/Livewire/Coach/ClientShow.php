<?php

declare(strict_types=1);

namespace App\Livewire\Coach;

use App\Enums\PlanStatus;
use App\Livewire\Concerns\InteractsWithUser;
use App\Models\CoachClientLink;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Read-only client view; every section is gated by the member's consent scopes. */
#[Layout('layouts.app')]
final class ClientShow extends Component
{
    use InteractsWithUser;

    #[Locked]
    public int $clientId;

    public function mount(User $client): void
    {
        $this->clientId = $client->id;
        $this->link(); // 404 unless an active, consented link exists
    }

    private function link(): CoachClientLink
    {
        return $this->user()->clientLinks()->active()->where('client_id', $this->clientId)->firstOrFail();
    }

    public function render(): View
    {
        $link = $this->link();
        $scopes = $link->scopes;
        $client = User::query()->with('latestScreening')->findOrFail($this->clientId);

        return view('livewire.coach.client-show', [
            'client' => $client,
            'scopes' => $scopes,
            'plan' => in_array('plans', $scopes, true)
                ? $client->workoutPlans()->where('status', PlanStatus::Active->value)->withFullGraph()->latest('id')->first()
                : null,
            'logs' => in_array('logs', $scopes, true)
                ? $client->workoutLogs()->with('planDay')->withCount('sets')->latest('performed_on')->limit(15)->get()
                : collect(),
            'records' => in_array('progress', $scopes, true)
                ? $client->personalRecords()->with('exercise')->latest('achieved_on')->limit(12)->get()
                : collect(),
        ])->title($client->name);
    }
}
