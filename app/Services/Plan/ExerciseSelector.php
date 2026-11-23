<?php

declare(strict_types=1);

namespace App\Services\Plan;

use App\Enums\ExperienceLevel;
use App\Enums\MovementPattern;
use App\Models\Exercise;
use Illuminate\Support\Collection;

/**
 * In-memory selection over a pre-filtered library (one query per plan, zero N+1).
 * Eligibility = equipment owned ∧ no blocked contraindication ∧ level ≤ user level.
 */
final class ExerciseSelector
{
    /** @var Collection<int, Exercise> */
    private Collection $pool;

    /** @var array<int, true> */
    private array $used = [];

    /**
     * @param Collection<int, Exercise> $library
     * @param list<string> $equipment
     * @param list<string> $blockedTags
     */
    public function __construct(
        Collection $library,
        array $equipment,
        array $blockedTags,
        private readonly ExperienceLevel $level,
        private readonly bool $preferEquipment,
    ) {
        $this->pool = $library
            ->filter(fn (Exercise $e): bool => $e->is_active
                && $e->isAvailableWith($equipment)
                && $e->isSafeFor($blockedTags)
                && $e->suits($level))
            ->values();
    }

    /** Prefers exercises not yet used this week for variety; reuses if the pool is thin. */
    public function pick(MovementPattern $pattern, bool $lowImpactOnly = false): ?Exercise
    {
        $candidates = $this->candidates($pattern, $lowImpactOnly);
        $chosen = $candidates->first(fn (Exercise $e): bool => ! isset($this->used[$e->id])) ?? $candidates->first();

        if ($chosen !== null) {
            $this->used[$chosen->id] = true;
        }

        return $chosen;
    }

    public function substituteFor(Exercise $exercise): ?Exercise
    {
        return $this->candidates($exercise->pattern, $exercise->is_low_impact)
            ->first(fn (Exercise $e): bool => $e->id !== $exercise->id);
    }

    /** @return Collection<int, Exercise> ranked: closest level, location fit, low impact, stable id */
    private function candidates(MovementPattern $pattern, bool $lowImpactOnly): Collection
    {
        $userRank = $this->level->rank();
        $key = fn (Exercise $e): array => [
            $userRank - $e->level->rank(),
            ($e->equipment === []) === $this->preferEquipment ? 1 : 0,
            $e->is_low_impact ? 0 : 1,
            $e->id,
        ];

        return $this->pool
            ->filter(fn (Exercise $e): bool => $e->pattern === $pattern && (! $lowImpactOnly || $e->is_low_impact))
            ->sort(fn (Exercise $a, Exercise $b): int => $key($a) <=> $key($b))
            ->values();
    }
}
