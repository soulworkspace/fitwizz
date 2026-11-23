<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SafetyScreening;
use App\Models\User;

final class SafetyScreeningPolicy
{
    /** Filament review queue. */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, SafetyScreening $screening): bool
    {
        return $user->id === $screening->user_id
            || $user->isAdmin()
            || $screening->user->grantsCoachAccess($user, 'screening');
    }

    /** Screenings are immutable records; members submit a new one instead. */
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, SafetyScreening $screening): bool
    {
        return false;
    }

    public function delete(User $user, SafetyScreening $screening): bool
    {
        return false;
    }

    /** Admins or listed clinical staff; never on their own screening; only open referrals. */
    public function clear(User $user, SafetyScreening $screening): bool
    {
        $allowed = $user->isAdmin() || in_array($user->email, config('fitwizz.clinical_staff', []), true);

        return $allowed
            && $user->is_active
            && $user->id !== $screening->user_id
            && $screening->referral_required
            && ! $screening->isClinicianCleared();
    }
}
