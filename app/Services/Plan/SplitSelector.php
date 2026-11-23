<?php

declare(strict_types=1);

namespace App\Services\Plan;

use App\Enums\ExperienceLevel;
use App\Enums\GoalType;
use App\Enums\MovementPattern as P;
use App\Enums\PlanSplit;
use App\Enums\RiskLevel;

/**
 * Chooses a balanced weekly split. Sessions stay focused (4–5 patterns max),
 * so no single day tries to hit every muscle group.
 */
final class SplitSelector
{
    /** focus => main-block movement patterns, in priority order (trimmed by session length). */
    public const TEMPLATES = [
        'full_body_a' => [P::Squat, P::HorizontalPush, P::HorizontalPull, P::CoreAntiExtension],
        'full_body_b' => [P::Hinge, P::VerticalPush, P::VerticalPull, P::Lunge, P::CoreRotation],
        'upper' => [P::HorizontalPush, P::HorizontalPull, P::VerticalPush, P::VerticalPull, P::CoreAntiExtension],
        'lower' => [P::Squat, P::Hinge, P::Lunge, P::CoreRotation],
        'push' => [P::HorizontalPush, P::VerticalPush, P::HorizontalPush, P::CoreAntiExtension],
        'pull' => [P::VerticalPull, P::HorizontalPull, P::HorizontalPull, P::Carry],
        'legs' => [P::Squat, P::Hinge, P::Lunge, P::CoreRotation],
        'core_conditioning' => [P::CoreAntiExtension, P::Carry, P::CoreRotation, P::Lunge],
    ];

    public function strengthDays(GoalType $goal, ExperienceLevel $xp, RiskLevel $risk, int $trainingDays): int
    {
        $byGoal = match ($goal) {
            GoalType::Strength, GoalType::MuscleGain => $xp === ExperienceLevel::Advanced ? 5 : 4,
            GoalType::Endurance => $trainingDays >= 3 ? 2 : 1,
            default => 3,
        };
        $byExperience = match ($xp) {
            ExperienceLevel::Beginner => 3,
            ExperienceLevel::Intermediate => 4,
            ExperienceLevel::Advanced => 5,
        };
        $byRisk = $risk === RiskLevel::Clear ? 5 : 3;

        return max(1, min($trainingDays, $byGoal, $byExperience, $byRisk));
    }

    /** @return array{split: PlanSplit, focuses: list<string>} */
    public function select(GoalType $goal, ExperienceLevel $xp, int $strengthDays, bool $advancedSplitsAllowed): array
    {
        $fullBody = ['full_body_a', 'full_body_b', 'full_body_a'];
        $hypertrophyOrStrength = in_array($goal, [GoalType::MuscleGain, GoalType::Strength], true);

        [$split, $focuses] = match (true) {
            $goal === GoalType::Endurance && $strengthDays <= 2 => [PlanSplit::Conditioning, array_slice($fullBody, 0, $strengthDays)],
            $strengthDays <= 2 => [PlanSplit::FullBody, array_slice($fullBody, 0, $strengthDays)],
            $strengthDays === 3 && $advancedSplitsAllowed && $hypertrophyOrStrength && $xp !== ExperienceLevel::Beginner
                => [PlanSplit::PushPullLegs, ['push', 'pull', 'legs']],
            $strengthDays === 3 => [PlanSplit::FullBody, $fullBody],
            $strengthDays === 4 => [PlanSplit::UpperLower, ['upper', 'lower', 'upper', 'lower']],
            $advancedSplitsAllowed && $xp === ExperienceLevel::Advanced => [PlanSplit::PushPullLegs, ['push', 'pull', 'legs', 'upper', 'lower']],
            default => [PlanSplit::Hybrid, ['upper', 'lower', 'core_conditioning', 'upper', 'lower']],
        };

        return ['split' => $split, 'focuses' => $focuses];
    }
}
