<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Livewire\Auth\Concerns\RegistersPortalUser;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class Register extends Component
{
    use RegistersPortalUser;

    public function register(): void
    {
        $this->validate($this->registrationRules(emailRequired: false));

        $user = $this->createPortalUser(User::ROLE_MEMBER, active: true, maxPerHour: 5);
        if ($user === null) {
            return;
        }

        Auth::guard('web')->login($user);
        session()->regenerate();

        $this->redirectRoute('member.onboarding', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.auth.register', ['coach' => false])->title(__('app.auth.register'));
    }
}
