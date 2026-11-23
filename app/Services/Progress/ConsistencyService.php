<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Models\User;
use Carbon\CarbonImmutable;

final class ConsistencyService
{
    /**
     * @return array{weekly: list<array{week: string, count: int}>, streak_weeks: int, last_28_days: int, total: int, planned_per_week: int}
     */
    public function summary(User $user, int $weeks = 8): array
    {
        $user->loadMissing(['profile', 'activePlan']);
        $now = CarbonImmutable::now($user->profile?->timezone ?? config('app.timezone'));
        $thisWeek = $now->startOfWeek();
        $from = $thisWeek->subWeeks($weeks - 1);

        $dates = $user->workoutLogs()
            ->where('performed_on', '>=', $from->toDateString())
            ->pluck('performed_on');

        $buckets = array_fill(0, $weeks, 0);
        $last28 = 0;
        foreach ($dates as $date) {
            $d = CarbonImmutable::parse($date);
            $index = (int) floor($from->diffInDays($d->startOfWeek()) / 7);
            if ($index >= 0 && $index < $weeks) {
                $buckets[$index]++;
            }
            if ($d->greaterThanOrEqualTo($now->subDays(27)->startOfDay())) {
                $last28++;
            }
        }

        // Streak counts back from last week when the current week has no session yet.
        $streak = 0;
        $start = $buckets[$weeks - 1] > 0 ? $weeks - 1 : $weeks - 2;
        for ($i = $start; $i >= 0 && $buckets[$i] > 0; $i--) {
            $streak++;
        }

        $planned = $user->activePlan ? $user->activePlan->strength_days + $user->activePlan->cardio_sessions : 0;

        return [
            'weekly' => array_map(
                static fn (int $i, int $count): array => ['week' => $from->addWeeks($i)->format('d/m'), 'count' => $count],
                array_keys($buckets),
                $buckets,
            ),
            'streak_weeks' => $streak,
            'last_28_days' => $last28,
            'total' => $user->workoutLogs()->count(),
            'planned_per_week' => $planned,
        ];
    }
}
