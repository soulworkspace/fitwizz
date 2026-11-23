<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Feature;
use App\Models\User;
use App\Models\WorkoutPlan;
use App\Services\Billing\Entitlements;

final class WorkoutPlanPolicy
{
    public function __construct(private readonly Entitlements $entitlements) {}

    public function view(User $user, WorkoutPlan $plan): bool
    {
        return $user->id === $plan->user_id
            || $plan->user->grantsCoachAccess($user, 'plans');
    }

    public function update(User $user, WorkoutPlan $plan): bool
    {
        return $user->id === $plan->user_id;
    }

    public function delete(User $user, WorkoutPlan $plan): bool
    {
        return $user->id === $plan->user_id;
    }

    public function export(User $user, WorkoutPlan $plan): bool
    {
        return $this->view($user, $plan) && $this->entitlements->allows($user, Feature::PdfExport);
    }
}
