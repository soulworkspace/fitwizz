<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\WorkoutLog;

final class WorkoutLogPolicy
{
    public function view(User $user, WorkoutLog $log): bool
    {
        return $user->id === $log->user_id || $log->user->grantsCoachAccess($user, 'logs');
    }

    public function update(User $user, WorkoutLog $log): bool
    {
        return $user->id === $log->user_id;
    }

    public function delete(User $user, WorkoutLog $log): bool
    {
        return $user->id === $log->user_id;
    }
}
