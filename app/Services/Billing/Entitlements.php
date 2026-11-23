<?php

declare(strict_types=1);

namespace App\Services\Billing;

use App\Enums\Feature;
use App\Enums\PlanStatus;
use App\Exceptions\EntitlementException;
use App\Models\User;

/** Freemium / Premium / Coach gates, driven by config/fitwise.php. */
final class Entitlements
{
    public function allows(User $user, Feature $feature): bool
    {
        return in_array($feature->value, $this->tierConfig($user)['features'] ?? [], true);
    }

    /** @throws EntitlementException */
    public function assert(User $user, Feature $feature): void
    {
        if (! $this->allows($user, $feature)) {
            throw EntitlementException::featureLocked($feature->value);
        }
    }

    /**
     * Free tier: limited regenerations per rolling week while an active plan exists.
     * A plan suspended by a safety re-screen can always be rebuilt.
     *
     * @throws EntitlementException
     */
    public function assertCanGeneratePlan(User $user): void
    {
        if ($this->allows($user, Feature::UnlimitedRegeneration)) {
            return;
        }

        $hasActive = $user->workoutPlans()->where('status', PlanStatus::Active->value)->exists();
        if (! $hasActive) {
            return;
        }

        $limit = (int) ($this->tierConfig($user)['plan_generations_per_week'] ?? 1);
        $recent = $user->workoutPlans()->where('created_at', '>=', now()->subWeek())->count();

        if ($recent >= $limit) {
            throw EntitlementException::regenerationLimit();
        }
    }

    /** @return array{features?: list<string>, plan_generations_per_week?: int|null} */
    private function tierConfig(User $user): array
    {
        return (array) config('fitwise.tiers.' . $user->effectiveTier()->value, []);
    }
}
