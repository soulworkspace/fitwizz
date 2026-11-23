<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Livewire\Auth\Concerns\RegistersPortalUser;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Coach accounts start inactive and are approved from the admin panel (kept from the seller flow). */
#[Layout('layouts.guest')]
class CoachRegister extends Component
{
    use RegistersPortalUser;

    public function register(): void
    {
        $this->validate($this->registrationRules(emailRequired: true));

        if ($this->createPortalUser(User::ROLE_COACH, active: false, maxPerHour: 3) === null) {
            return;
        }

        session()->flash('status', __('app.coach.pending_review'));
        $this->redirectRoute('coach.login', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.auth.register', ['coach' => true])->title(__('app.coach.register'));
    }
}
