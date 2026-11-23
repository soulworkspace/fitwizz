<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Livewire\Concerns\InteractsWithUser;
use App\Models\CoachClientLink;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** Member-side consent management: grant / revoke a coach's read access per scope. */
final class CoachAccess extends Component
{
    use InteractsWithUser;

    public string $coach_email = '';

    /** @var list<string> */
    public array $scopes = ['plans', 'logs', 'progress'];

    public function grant(): void
    {
        $this->validate([
            'coach_email' => ['required', 'email', 'max:255'],
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*' => ['distinct', Rule::in(CoachClientLink::SCOPES)],
        ]);

        $member = $this->user();
        $coach = User::query()->where('email', mb_strtolower(trim($this->coach_email)))->first();

        if ($coach === null || ! $coach->isCoach() || ! $coach->is_active || $coach->id === $member->id) {
            $this->addError('coach_email', __('app.coach_access.not_found'));

            return;
        }

        DB::transaction(function () use ($member, $coach): void {
            $link = CoachClientLink::query()->where('coach_id', $coach->id)->where('client_id', $member->id)->first()
                ?? new CoachClientLink();

            // Consent fields are deliberately not mass-assignable.
            $link->forceFill([
                'coach_id' => $coach->id,
                'client_id' => $member->id,
                'scopes' => array_values(array_unique($this->scopes)),
                'consent_granted_at' => now(),
                'revoked_at' => null,
            ])->save();
        });

        $this->reset('coach_email');
        $this->toast(__('app.coach_access.granted', ['name' => $coach->name]));
    }

    public function revoke(int $id): void
    {
        $this->user()->coachLinks()->whereKey($id)->update(['revoked_at' => now()]);
        $this->toast(__('app.coach_access.revoked'));
    }

    public function render(): View
    {
        return view('livewire.settings.coach-access', [
            'links' => $this->user()->coachLinks()->active()->with('coach:id,name,email')->get(),
        ]);
    }
}
