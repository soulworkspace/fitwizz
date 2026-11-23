<?php

declare(strict_types=1);

namespace App\Services\Plan;

use App\Enums\ExperienceLevel;
use App\Enums\GoalType;
use App\Enums\RiskLevel;

/** Mutable per-build state, kept out of the stateless, container-shared PlanBuilder. */
final class PlanContext
{
    /** @var list<string> movement patterns with no safe/available exercise */
    public array $skipped = [];

    public function __construct(
        public readonly GoalType $goal,
        public readonly ExperienceLevel $xp,
        public readonly RiskLevel $risk,
        public readonly ExerciseSelector $selector,
        public readonly int $mainSlots,
    ) {}
}
