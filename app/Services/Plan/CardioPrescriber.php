<?php

declare(strict_types=1);

namespace App\Services\Plan;

use App\Data\CardioSession;
use App\Enums\ExperienceLevel;
use App\Enums\GoalType;
use App\Enums\RiskLevel;

final class CardioPrescriber
{
    /** @return list<CardioSession> weekly sessions; steady first, max one interval session */
    public function prescribe(GoalType $goal, ExperienceLevel $xp, RiskLevel $risk): array
    {
        $count = match ($goal) {
            GoalType::FatLoss => 3,
            GoalType::Endurance => 4,
            GoalType::GeneralFitness, GoalType::Maintenance => 2,
            GoalType::MuscleGain, GoalType::Strength => 1,
        };

        $cautious = $risk !== RiskLevel::Clear;
        $minutes = [20, 30, 40][$xp->rank() - 1] + ($goal === GoalType::Endurance ? 10 : 0);
        if ($cautious) {
            $minutes = min($minutes, 30);
        }

        $intervalsAllowed = ! $cautious
            && $xp !== ExperienceLevel::Beginner
            && in_array($goal, [GoalType::FatLoss, GoalType::Endurance, GoalType::GeneralFitness], true);

        $sessions = [];
        for ($i = 0; $i < $count; $i++) {
            $intervals = $intervalsAllowed && $i === 1;
            $sessions[] = new CardioSession(
                intervals: $intervals,
                minutes: $intervals ? 20 : $minutes,
                intensity: $intervals ? 'rpe_7_intervals' : 'zone_2',
                lowImpactOnly: $cautious,
            );
        }

        return $sessions;
    }
}
