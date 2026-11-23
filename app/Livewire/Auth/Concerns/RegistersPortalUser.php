<?php

declare(strict_types=1);

namespace App\Livewire\Auth\Concerns;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

trait RegistersPortalUser
{
    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $accept_terms = false;

    /** Algerian mobile format kept from the original platform (05/06/07 + 8 digits). */
    public const PHONE_REGEX = '/^0[567][0-9]{8}$/';

    protected function registrationRules(bool $emailRequired): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['required', 'string', 'regex:' . self::PHONE_REGEX, 'unique:users,phone'],
            'email' => [$emailRequired ? 'required' : 'nullable', 'email', 'lowercase', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'accept_terms' => ['accepted'],
        ];
    }

    protected function createPortalUser(string $role, bool $active, int $maxPerHour): ?User
    {
        $key = $role . '-registration:' . request()->ip();
        if (RateLimiter::tooManyAttempts($key, $maxPerHour)) {
            $this->addError('phone', __('app.auth.too_many_signups'));

            return null;
        }
        RateLimiter::hit($key, 3600);

        $user = DB::transaction(function () use ($role, $active): User {
            $user = User::create([
                'name' => strip_tags(trim($this->name)),
                'phone' => $this->phone,
                'email' => $this->email !== '' ? $this->email : null,
                'password' => $this->password,
                'is_active' => $active,
                'locale' => app()->getLocale(),
            ]);
            $user->syncRoles(Role::findOrCreate($role, 'web'));

            return $user;
        });

        event(new Registered($user));

        return $user;
    }
}
