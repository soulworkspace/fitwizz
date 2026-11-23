<?php

declare(strict_types=1);

namespace App\Services\Plan;

use App\Data\CardioSession;
use App\Data\Prescription;
use App\Enums\DayType;
use App\Enums\GoalType;
use App\Enums\MovementPattern;
use App\Enums\PlanStatus;
use App\Enums\RiskLevel;
use App\Enums\SessionPhase;
use App\Enums\TrainingLocation;
use App\Models\Exercise;
use App\Models\SafetyScreening;
use App\Models\User;
use App\Models\WorkoutPlan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Builds a 7-day starter plan. Callers MUST pass a screening returned by SafetyGuard
 * (see GenerateStarterPlan) — this class does not re-check the gate.
 */
final class PlanBuilder
{
    public const VERSION = '1.0';

    private const WARMUP_MOBILITY = 2;

    private const COOLDOWN_STRETCHES = 2;

    private const RECOVERY_ITEMS = 3;

    public function __construct(
        private readonly SplitSelector $splits,
        private readonly VolumePrescriber $volume,
        private readonly CardioPrescriber $cardio,
        private readonly TimelineEstimator $timeline,
    ) {}

    public function build(User $user, SafetyScreening $screening, bool $advancedSplitsAllowed): WorkoutPlan
    {
        $user->loadMissing(['profile', 'preference', 'primaryGoal']);
        $profile = $user->profile;
        $preference = $user->preference;
        $goal = $user->primaryGoal;

        $xp = $profile->experience_level;
        $risk = $screening->effectiveRisk();
        $trainingDays = $preference->trainingDays();

        $strengthCount = $this->splits->strengthDays($goal->type, $xp, $risk, count($trainingDays));
        ['split' => $split, 'focuses' => $focuses] = $this->splits->select($goal->type, $xp, $strengthCount, $advancedSplitsAllowed);
        $strengthDays = $this->spread($trainingDays, $strengthCount);
        $focusByDay = array_combine($strengthDays, $focuses);

        // Full cardio sessions go on non-strength training days; overflow becomes short finishers.
        $queue = $this->cardio->prescribe($goal->type, $xp, $risk);
        $cardioByDay = [];
        foreach (array_diff($trainingDays, $strengthDays) as $day) {
            if ($queue === []) {
                break;
            }
            $cardioByDay[$day] = array_shift($queue);
        }
        $finisherByDay = [];
        foreach ($strengthDays as $day) {
            if ($queue === []) {
                break;
            }
            $finisherByDay[$day] = array_shift($queue)->asFinisher();
        }

        $selector = new ExerciseSelector(
            Exercise::query()->active()->get(),
            $profile->availableEquipment(),
            $screening->contraindications,
            $xp,
            preferEquipment: $profile->training_location === TrainingLocation::Gym,
        );

        $ctx = new PlanContext($goal->type, $xp, $risk, $selector, $this->mainSlots($preference->session_minutes));
        $days = [];
        $previous = null;
        foreach (range(1, 7) as $dow) {
            $days[$dow] = match (true) {
                isset($focusByDay[$dow]) => $this->strengthDay($ctx, $dow, $focusByDay[$dow], $finisherByDay[$dow] ?? null, $preference->session_minutes),
                isset($cardioByDay[$dow]) => $this->cardioDay($ctx, $dow, $cardioByDay[$dow]),
                // Mobility after a strength day or on an unused training day; otherwise full rest.
                $previous === DayType::Strength || in_array($dow, $trainingDays, true) => $this->recoveryDay($ctx, $dow),
                default => ['attributes' => ['day_of_week' => $dow, 'type' => DayType::Rest], 'items' => []],
            };
            $previous = $days[$dow]['attributes']['type'];
        }

        $timeline = $this->timeline->estimate($goal->type, $xp, $risk);
        $startsOn = CarbonImmutable::now($profile->timezone)->startOfDay();

        return DB::transaction(function () use ($user, $goal, $screening, $split, $strengthCount, $cardioByDay, $finisherByDay, $risk, $timeline, $startsOn, $days, $focusByDay, $ctx, $preference): WorkoutPlan {
            $user->workoutPlans()
                ->whereIn('status', [PlanStatus::Active->value, PlanStatus::Suspended->value, PlanStatus::Draft->value])
                ->update(['status' => PlanStatus::Archived->value]);

            $plan = $user->workoutPlans()->create([
                'goal_id' => $goal->id,
                'safety_screening_id' => $screening->id,
                'split' => $split,
                'goal_type' => $goal->type,
                'risk_level' => $risk,
                'strength_days' => $strengthCount,
                'cardio_sessions' => count($cardioByDay) + count($finisherByDay),
                'status' => PlanStatus::Active,
                'starts_on' => $startsOn,
                'review_on' => $startsOn->addWeeks($timeline->reviewEveryWeeks),
                'timeline_min_weeks' => $timeline->minWeeks,
                'timeline_max_weeks' => $timeline->maxWeeks,
                'review_every_weeks' => $timeline->reviewEveryWeeks,
                'generator_version' => self::VERSION,
                'meta' => [
                    'focus_by_day' => $focusByDay,
                    'skipped_patterns' => array_values(array_unique($ctx->skipped)),
                    'screening_flags' => $screening->flags,
                    'contraindications' => $screening->contraindications,
                    'session_minutes' => $preference->session_minutes,
                ],
            ]);

            foreach ($days as $day) {
                $planDay = $plan->days()->create($day['attributes']);
                if ($day['items'] !== []) {
                    $planDay->items()->createMany($day['items']);
                }
            }

            return $plan->load(['goal', 'days.items.exercise', 'days.items.substitute']);
        });
    }

    /** @return array{attributes: array<string, mixed>, items: list<array<string, mixed>>} */
    private function strengthDay(PlanContext $ctx, int $dow, string $focus, ?CardioSession $finisher, int $minutes): array
    {
        $items = [];
        $this->warmup($ctx, $items);

        foreach (array_slice(SplitSelector::TEMPLATES[$focus], 0, $ctx->mainSlots) as $pattern) {
            $exercise = $ctx->selector->pick($pattern);
            if ($exercise === null) {
                $ctx->skipped[] = $pattern->value; // surfaced in UI: "no safe option with your equipment"
                continue;
            }
            $this->push($items, $exercise, SessionPhase::Main,
                $this->volume->main($ctx->goal, $ctx->xp, $ctx->risk, $exercise),
                $ctx->selector->substituteFor($exercise));
        }

        if ($finisher !== null) {
            $this->addCardio($ctx, $items, $finisher);
        }
        $this->cooldown($ctx, $items, self::COOLDOWN_STRETCHES);

        return ['attributes' => ['day_of_week' => $dow, 'type' => DayType::Strength, 'focus' => $focus, 'target_minutes' => $minutes], 'items' => $items];
    }

    private function cardioDay(PlanContext $ctx, int $dow, CardioSession $session): array
    {
        $items = [];
        if ($m = $ctx->selector->pick(MovementPattern::Mobility)) {
            $this->push($items, $m, SessionPhase::Warmup, $this->volume->warmup($m));
        }
        $this->addCardio($ctx, $items, $session);
        $this->cooldown($ctx, $items, 1);

        return [
            'attributes' => ['day_of_week' => $dow, 'type' => DayType::Cardio, 'focus' => $session->intervals ? 'intervals' : 'steady', 'target_minutes' => $session->minutes + 10],
            'items' => $items,
        ];
    }

    private function recoveryDay(PlanContext $ctx, int $dow): array
    {
        $items = [];
        $this->warmup($ctx, $items, withCardio: false, count: 1);
        $this->cooldown($ctx, $items, self::RECOVERY_ITEMS - count($items));

        return ['attributes' => ['day_of_week' => $dow, 'type' => DayType::Recovery, 'focus' => 'mobility', 'target_minutes' => 15], 'items' => $items];
    }

    private function warmup(PlanContext $ctx, array &$items, bool $withCardio = true, int $count = self::WARMUP_MOBILITY): void
    {
        if ($withCardio && $c = $ctx->selector->pick(MovementPattern::Cardio, lowImpactOnly: true)) {
            $this->push($items, $c, SessionPhase::Warmup, $this->volume->warmup($c));
        }
        for ($i = 0; $i < $count; $i++) {
            if ($m = $ctx->selector->pick(MovementPattern::Mobility)) {
                $this->push($items, $m, SessionPhase::Warmup, $this->volume->warmup($m));
            }
        }
    }

    private function cooldown(PlanContext $ctx, array &$items, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            if ($s = $ctx->selector->pick(MovementPattern::Stretch)) {
                $this->push($items, $s, SessionPhase::Cooldown, $this->volume->cooldown($s));
            }
        }
    }

    private function addCardio(PlanContext $ctx, array &$items, CardioSession $session): void
    {
        $exercise = $session->intervals
            ? $ctx->selector->pick(MovementPattern::Intervals, $session->lowImpactOnly)
            : null;
        // Fall back to steady state if no safe interval option exists.
        if ($exercise === null) {
            $session = $session->intervals ? new CardioSession(false, $session->minutes, 'zone_2', $session->lowImpactOnly) : $session;
            $exercise = $ctx->selector->pick(MovementPattern::Cardio, $session->lowImpactOnly);
        }
        if ($exercise === null) {
            $ctx->skipped[] = MovementPattern::Cardio->value;

            return;
        }
        $this->push($items, $exercise, SessionPhase::Cardio, $this->volume->cardio($session), $ctx->selector->substituteFor($exercise));
    }

    private function push(array &$items, Exercise $exercise, SessionPhase $phase, Prescription $p, ?Exercise $substitute = null): void
    {
        $items[] = [
            'exercise_id' => $exercise->id,
            'substitute_exercise_id' => $substitute?->id,
            'phase' => $phase,
            'position' => count($items) + 1,
            ...$p->toColumns(),
        ];
    }

    /** Main-block exercise count from session length (warm-up + cool-down ≈ 15 min). */
    private function mainSlots(int $sessionMinutes): int
    {
        return max(3, min(6, intdiv($sessionMinutes - 15, 8)));
    }

    /**
     * Evenly spaces $count strength days across the user's training days.
     *
     * @param list<int> $days
     * @return list<int>
     */
    private function spread(array $days, int $count): array
    {
        $n = count($days);
        if ($count >= $n) {
            return $days;
        }

        return array_map(static fn (int $i): int => $days[(int) floor($i * $n / $count)], range(0, $count - 1));
    }
}

