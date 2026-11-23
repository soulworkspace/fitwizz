<?php

declare(strict_types=1);

namespace App\Livewire\Auth\Concerns;

use App\Models\User;
use App\Support\PortalRedirector;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Shared login flow kept from the original core: email-or-phone, rate limiting,
 * inactive-account guard, and one-portal-per-account enforcement.
 */
trait AuthenticatesPortal
{
    public string $login = '';

    public string $password = '';

    public bool $remember = false;

    /** Portal role this form signs into (User::ROLE_*). */
    abstract protected function portal(): string;

    protected function attemptPortalLogin(PortalRedirector $redirector): ?User
    {
        $data = $this->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $guard = Auth::guard('web');
        $key = $this->portal() . '-login:' . sha1(Str::lower($data['login']) . '|' . request()->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('login', __('app.auth.throttle', ['seconds' => RateLimiter::availableIn($key)]));

            return null;
        }

        if (! $guard->attempt([$field => trim($data['login']), 'password' => $data['password']], $this->remember)) {
            RateLimiter::hit($key, 60);
            $this->reset('password');
            $this->addError('login', __('app.auth.failed'));

            return null;
        }

        RateLimiter::clear($key);

        /** @var User $user */
        $user = $guard->user();

        if (! $user->is_active) {
            $this->logoutSilently();
            $this->addError('login', __($this->portal() === User::ROLE_COACH ? 'app.auth.coach_pending' : 'app.auth.inactive'));

            return null;
        }

        request()->session()->regenerate();

        if ($user->portalRole() !== $this->portal()) {
            $destination = $redirector->loginRouteFor($user);
            $this->logoutSilently();

            if ($destination !== null) {
                session()->flash('status', __('app.auth.use_your_portal'));
                $this->redirectRoute($destination);

                return null;
            }

            $this->addError('login', __('app.auth.no_portal'));

            return null;
        }

        return $user;
    }

    private function logoutSilently(): void
    {
        Auth::guard('web')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
    }
}
