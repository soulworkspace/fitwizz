<?php

declare(strict_types=1);

namespace App\Livewire\MyCoach;

use App\Actions\Coach\LinkCoach;
use App\Actions\Coach\UnlinkCoach;
use App\Http\Requests\Coach\LinkCoachRequest;
use App\Livewire\Concerns\InteractsWithUser;
use App\Models\CoachClientLink;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Member page: link / change / unlink a coach and view the linked coach's full profile. */
#[Layout('layouts.app')]
final class Show extends Component
{
    use InteractsWithUser;

    public string $identifier = '';

    /** @var list<string> */
    public array $scopes = ['plans', 'logs', 'progress'];

    /** Replace the current coach instead of adding a second one. */
    public bool $replace = true;

    public function link(LinkCoach $action): void
    {
        $member = $this->user();
        Gate::forUser($member)->authorize('create', CoachClientLink::class);

        $this->validate(LinkCoachRequest::rulesFor($member), [], LinkCoachRequest::attributesFor());

        $coach = $action->resolveCoach($this->identifier);

        try {
            $action->execute($member, $coach, $this->scopes, $this->replace);
        } catch (DomainException $e) {
            $this->addError('identifier', __($e->getMessage()));

            return;
        }

        $this->reset('identifier');
        $this->toast(__('app.my_coach.linked', ['name' => $coach->name]));
    }

    public function unlink(int $linkId, UnlinkCoach $action): void
    {
        $link = $this->user()->coachLinks()->active()->find($linkId);
        if ($link === null) {
            return;
        }

        Gate::forUser($this->user())->authorize('delete', $link);
        $action->execute($link);
        $this->toast(__('app.my_coach.unlinked'));
    }

    /** @return Collection<int, CoachClientLink> */
    private function links(): Collection
    {
        return $this->user()->coachLinks()->active()
            ->with([
                'coach:id,name,email,phone,whatsapp,avatar,bio,is_active',
                'coach.coachProfile',
            ])
            ->latest('consent_granted_at')
            ->get();
    }

    public function render(): View
    {
        return view('livewire.my-coach.show', ['links' => $this->links()])->title(__('app.my_coach.title'));
    }
}
