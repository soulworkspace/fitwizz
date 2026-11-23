<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\ExperienceLevel;
use App\Enums\GoalType;
use App\Enums\PlanSplit;
use App\Enums\RiskLevel;
use App\Services\Plan\SplitSelector;
use PHPUnit\Framework\TestCase;

final class SplitSelectorTest extends TestCase
{
    public function test_beginner_gets_full_body_capped_at_three_days(): void
    {
        $s = new SplitSelector();
        $days = $s->strengthDays(GoalType::MuscleGain, ExperienceLevel::Beginner, RiskLevel::Clear, 6);

        $this->assertSame(3, $days);
        $this->assertSame(PlanSplit::FullBody, $s->select(GoalType::MuscleGain, ExperienceLevel::Beginner, $days, true)['split']);
    }

    public function test_caution_caps_strength_days(): void
    {
        $this->assertSame(3, (new SplitSelector())->strengthDays(GoalType::Strength, ExperienceLevel::Advanced, RiskLevel::Caution, 6));
    }

    public function test_no_session_trains_every_pattern(): void
    {
        foreach (SplitSelector::TEMPLATES as $patterns) {
            $this->assertLessThanOrEqual(5, count($patterns));
        }
    }
}
