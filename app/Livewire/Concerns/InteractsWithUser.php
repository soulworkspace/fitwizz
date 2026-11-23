<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Models\User;
use Carbon\CarbonImmutable;

trait InteractsWithUser
{
    protected function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    /** "Now" in the user's own timezone (plans and logs are day-based). */
    protected function localNow(): CarbonImmutable
    {
        $user = $this->user()->loadMissing('profile');

        return CarbonImmutable::now($user->profile?->timezone ?? config('app.timezone'));
    }

    protected function toast(string $message, string $type = 'success'): void
    {
        $this->dispatch('toast', message: $message, type: $type);
    }
}
