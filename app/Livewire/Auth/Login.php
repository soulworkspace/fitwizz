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
class Login extends Component
{
    use AuthenticatesPortal;

    protected function portal(): string
    {
        return User::ROLE_MEMBER;
    }

    public function authenticate(PortalRedirector $redirector): void
    {
        $user = $this->attemptPortalLogin($redirector);

        if ($user !== null) {
            $this->redirect($redirector->memberDestination(request()), navigate: true);
        }
    }

    public function render(): View
    {
        return view('livewire.auth.login', ['coach' => false])->title(__('app.auth.login'));
    }
}
