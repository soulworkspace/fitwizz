<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Enums\PrMetric;
use App\Models\PersonalRecord;
use App\Models\SetLog;
use App\Models\User;
use App\Models\WorkoutLog;

final class PersonalRecordService
{
    /** @return list<PersonalRecord> records created or improved by this log */
    public function updateFromLog(User $user, WorkoutLog $log): array
    {
        $sets = $log->sets()->get();
        if ($sets->isEmpty()) {
            return [];
        }

        /** @var array<string, array{0: float, 1: SetLog}> $best */
        $best = [];
        foreach ($sets as $set) {
            $candidates = [
                PrMetric::MaxWeight->value => $set->weight_kg ?: null,
                PrMetric::MaxReps->value => (! $set->weight_kg && $set->reps) ? (float) $set->reps : null,
                PrMetric::EstimatedOneRepMax->value => $set->estimatedOneRepMax(),
                PrMetric::LongestDuration->value => $set->duration_sec ? (float) $set->duration_sec : null,
            ];
            foreach ($candidates as $metric => $value) {
                $key = "{$set->exercise_id}|{$metric}";
                if ($value !== null && (! isset($best[$key]) || $value > $best[$key][0])) {
                    $best[$key] = [$value, $set];
                }
            }
        }

        $existing = $user->personalRecords()
            ->whereIn('exercise_id', $sets->pluck('exercise_id')->unique()->all())
            ->get()
            ->keyBy(fn (PersonalRecord $r): string => "{$r->exercise_id}|{$r->metric->value}");

        $changed = [];
        foreach ($best as $key => [$value, $set]) {
            $current = $existing->get($key);
            if ($current !== null && $current->value >= $value) {
                continue;
            }
            [$exerciseId, $metric] = explode('|', $key);
            $changed[] = $user->personalRecords()->updateOrCreate(
                ['exercise_id' => (int) $exerciseId, 'metric' => $metric],
                ['value' => $value, 'achieved_on' => $log->performed_on, 'set_log_id' => $set->id],
            );
        }

        return $changed;
    }
}
