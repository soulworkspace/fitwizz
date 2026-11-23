<?php

declare(strict_types=1);

namespace App\Services\Plan;

use App\Data\Timeline;
use App\Enums\ExperienceLevel;
use App\Enums\GoalType;
use App\Enums\RiskLevel;

/** Ranges for first noticeable change with consistent adherence; reviewed every 4–6 weeks. */
final class TimelineEstimator
{
    public function estimate(GoalType $goal, ExperienceLevel $xp, RiskLevel $risk): Timeline
    {
        [$min, $max] = match ($goal) {
            GoalType::FatLoss => [8, 16],
            GoalType::MuscleGain => $xp === ExperienceLevel::Beginner ? [8, 16] : [12, 24],
            GoalType::Strength, GoalType::Endurance => [6, 12],
            GoalType::GeneralFitness, GoalType::Maintenance => [4, 8],
        };

        $conservative = $xp === ExperienceLevel::Beginner || $risk !== RiskLevel::Clear;

        return new Timeline(
            minWeeks: $min,
            maxWeeks: $risk === RiskLevel::Clear ? $max : $max + 4,
            reviewEveryWeeks: $conservative ? 4 : 6,
        );
    }
}
