<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Actions\Coach\LinkCoach;
use App\Actions\Coach\UnlinkCoach;
use App\Http\Requests\Coach\LinkCoachRequest;
use App\Livewire\Concerns\InteractsWithUser;
use App\Models\CoachClientLink;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/** Member-side consent management: grant / revoke a coach's read access per scope. */
final class CoachAccess extends Component
{
    use InteractsWithUser;

    /** Coach email or coach code. */
    public string $identifier = '';

    /** @var list<string> */
    public array $scopes = ['plans', 'logs', 'progress'];

    public function grant(LinkCoach $action): void
    {
        $member = $this->user();
        Gate::forUser($member)->authorize('create', CoachClientLink::class);

        $this->validate(LinkCoachRequest::rulesFor($member), [], LinkCoachRequest::attributesFor());
        $coach = $action->resolveCoach($this->identifier);

        try {
            $action->execute($member, $coach, $this->scopes);
        } catch (DomainException $e) {
            $this->addError('identifier', __($e->getMessage()));

            return;
        }

        $this->reset('identifier');
        $this->toast(__('app.coach_access.granted', ['name' => $coach->name]));
    }

    public function revoke(int $id, UnlinkCoach $action): void
    {
        $link = $this->user()->coachLinks()->active()->find($id);
        if ($link === null) {
            return;
        }

        Gate::forUser($this->user())->authorize('delete', $link);
        $action->execute($link);
        $this->toast(__('app.coach_access.revoked'));
    }

    public function render(): View
    {
        return view('livewire.settings.coach-access', [
            'links' => $this->user()->coachLinks()->active()->with('coach:id,name,email')->get(),
        ]);
    }
}
