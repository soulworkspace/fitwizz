<?php

declare(strict_types=1);

namespace App\Services\Plan;

use App\Data\CardioSession;
use App\Data\Prescription;
use App\Enums\ExperienceLevel;
use App\Enums\GoalType;
use App\Enums\RiskLevel;
use App\Models\Exercise;

/** Conservative starter loading. Intensity uses reps-in-reserve, never %1RM tests. */
final class VolumePrescriber
{
    public function main(GoalType $goal, ExperienceLevel $xp, RiskLevel $risk, Exercise $ex): Prescription
    {
        $i = $xp->rank() - 1;

        [$sets, $min, $max, $rest, $rir] = match ($goal) {
            GoalType::Strength => [[3, 4, 5][$i], [6, 4, 3][$i], [8, 6, 5][$i], [120, 150, 180][$i], 2],
            GoalType::MuscleGain => [[3, 4, 4][$i], 8, 12, 90, 2],
            GoalType::Endurance => [[2, 3, 3][$i], 12, 20, 45, 3],
            default => [[2, 3, 3][$i], 10, 15, 60, 3],
        };

        if ($xp === ExperienceLevel::Beginner) {
            $rir = 3;
        }
        if (! $ex->is_compound) {
            [$min, $max, $rest] = [max($min, 10), max($max, 15), min($rest, 75)];
        }
        if ($risk !== RiskLevel::Clear) {
            [$sets, $rest, $rir] = [max(2, $sets - 1), $rest + 30, max($rir, 3)];
        }

        return $ex->isTimeBased()
            ? new Prescription($sets, null, null, $ex->duration_sec, min($rest, 60), "rir_{$rir}")
            : new Prescription($sets, $min, $max, null, $rest, "rir_{$rir}");
    }

    public function warmup(Exercise $ex): Prescription
    {
        if ($ex->pattern->isCardio()) {
            return new Prescription(null, null, null, 300, null, 'easy');
        }

        return new Prescription(1, $ex->reps_min, $ex->reps_max, $ex->isTimeBased() ? $ex->duration_sec : null, null, 'easy');
    }

    public function cooldown(Exercise $ex): Prescription
    {
        return new Prescription(1, null, null, $ex->duration_sec ?? 30, null, 'easy');
    }

    public function cardio(CardioSession $session): Prescription
    {
        return new Prescription(null, null, null, $session->minutes * 60, null, $session->intensity);
    }
}
