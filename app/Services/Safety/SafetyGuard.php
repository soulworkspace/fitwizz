<?php

declare(strict_types=1);

namespace App\Services\Safety;

use App\Exceptions\SafetyGateException;
use App\Models\SafetyScreening;
use App\Models\User;

/** Single choke-point every auto-prescription path must pass through. */
final class SafetyGuard
{
    /** @throws SafetyGateException */
    public function assertPlanAllowed(User $user): SafetyScreening
    {
        $user->loadMissing(['profile', 'preference', 'primaryGoal', 'latestScreening']);

        if ($user->profile === null || $user->preference === null || $user->primaryGoal === null) {
            throw SafetyGateException::profileIncomplete();
        }

        $screening = $user->latestScreening ?? throw SafetyGateException::screeningMissing();

        // Age bracket changed since screening (e.g. turned 18) → answers no longer apply.
        if ($screening->isExpired() || $screening->is_minor !== $user->profile->isMinor()) {
            throw SafetyGateException::screeningExpired();
        }

        if ($screening->blocksAutoPrescription()) {
            throw SafetyGateException::referralRequired($screening->flags);
        }

        return $screening;
    }

    public function canAutoPrescribe(User $user): bool
    {
        try {
            $this->assertPlanAllowed($user);

            return true;
        } catch (SafetyGateException) {
            return false;
        }
    }
}
