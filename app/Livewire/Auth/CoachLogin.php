<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Livewire\Auth\Concerns\AuthenticatesPortal;
use App\Models\User;
use App\Support\PortalRedirector;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class CoachLogin extends Component
{
    use AuthenticatesPortal;

    protected function portal(): string
    {
        return User::ROLE_COACH;
    }

    public function authenticate(PortalRedirector $redirector): void
    {
        if ($this->attemptPortalLogin($redirector) !== null) {
            $this->redirectRoute('coach.dashboard', navigate: true);
        }
    }

    public function render(): View
    {
        return view('livewire.auth.login', ['coach' => true])->title(__('app.coach.login'));
    }
}
