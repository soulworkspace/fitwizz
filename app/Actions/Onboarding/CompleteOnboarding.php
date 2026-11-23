<?php

declare(strict_types=1);

namespace App\Actions\Onboarding;

use App\Actions\Safety\SubmitSafetyScreening;
use App\Enums\GoalStatus;
use App\Enums\GoalType;
use App\Models\SafetyScreening;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Persists the whole onboarding wizard atomically and screens the user. */
final class CompleteOnboarding
{
    public function __construct(private readonly SubmitSafetyScreening $screening) {}

    /**
     * @param array<string, mixed> $profile     validated ProfileForm payload
     * @param array<string, mixed> $preferences validated PreferenceForm payload
     * @param array<string, mixed> $answers     validated safety answers
     */
    public function execute(User $user, array $profile, GoalType $goal, array $preferences, array $answers): SafetyScreening
    {
        return DB::transaction(function () use ($user, $profile, $goal, $preferences, $answers): SafetyScreening {
            $user->profile()->updateOrCreate([], $profile);
            $user->preference()->updateOrCreate([], $preferences);
            $this->setPrimaryGoal($user, $goal);

            $user->load(['profile', 'preference', 'primaryGoal']);
            $screening = $this->screening->execute($user, $answers);

            if ($user->onboarded_at === null) {
                $user->forceFill(['onboarded_at' => now()])->save();
            }

            return $screening;
        });
    }

    public function setPrimaryGoal(User $user, GoalType $type): void
    {
        $current = $user->primaryGoal()->first();
        if ($current?->type === $type) {
            return;
        }

        $current?->forceFill(['is_primary' => false, 'status' => GoalStatus::Paused])->save();

        $user->goals()->create([
            'type' => $type,
            'is_primary' => true,
            'status' => GoalStatus::Active,
            'started_on' => now()->toDateString(),
        ]);
        $user->unsetRelation('primaryGoal');
    }
}
