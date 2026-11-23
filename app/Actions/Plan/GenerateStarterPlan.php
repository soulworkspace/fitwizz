<?php

declare(strict_types=1);

namespace App\Actions\Plan;

use App\Enums\Feature;
use App\Exceptions\EntitlementException;
use App\Exceptions\SafetyGateException;
use App\Models\User;
use App\Models\WorkoutPlan;
use App\Services\Billing\Entitlements;
use App\Services\Plan\PlanBuilder;
use App\Services\Safety\SafetyGuard;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;

/** Entry point for Livewire: safety gate → entitlement → build. */
final class GenerateStarterPlan
{
    public function __construct(
        private readonly SafetyGuard $guard,
        private readonly Entitlements $entitlements,
        private readonly PlanBuilder $builder,
    ) {}

    /**
     * @throws SafetyGateException
     * @throws EntitlementException
     * @throws LockTimeoutException  double-submit while a build is running
     */
    public function execute(User $user): WorkoutPlan
    {
        return Cache::lock("plan-generate:{$user->id}", 20)->block(5, function () use ($user): WorkoutPlan {
            $screening = $this->guard->assertPlanAllowed($user);
            $this->entitlements->assertCanGeneratePlan($user);

            return $this->builder->build(
                $user,
                $screening,
                $this->entitlements->allows($user, Feature::AdvancedSplits),
            );
        });
    }
}
