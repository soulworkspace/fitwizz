<?php

declare(strict_types=1);

namespace App\Actions\Workout;

use App\Models\PersonalRecord;
use App\Models\PlanDay;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Services\Progress\PersonalRecordService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class LogWorkout
{
    public function __construct(private readonly PersonalRecordService $records) {}

    /**
     * @param array{duration_min?: int|string|null, rpe?: int|string|null, pain_reported?: bool, pain_location?: ?string, notes?: ?string} $session
     * @param array<int|string, array{exercise_id: int|string, sets: list<array{reps?: mixed, weight?: mixed, duration?: mixed}>}> $entries
     * @return array{log: WorkoutLog, records: list<PersonalRecord>}
     */
    public function execute(User $user, PlanDay $day, array $session, array $entries): array
    {
        Gate::forUser($user)->authorize('update', $day->plan);

        $day->loadMissing('items');
        // Only exercises prescribed for this day (or their substitutes) may be logged.
        $allowed = $day->items
            ->flatMap(fn ($i): array => [(int) $i->exercise_id, (int) $i->substitute_exercise_id])
            ->filter()->unique()->all();

        $rows = [];
        foreach ($entries as $entry) {
            $exerciseId = (int) ($entry['exercise_id'] ?? 0);
            if (! in_array($exerciseId, $allowed, true)) {
                continue;
            }
            $number = 0;
            foreach ($entry['sets'] ?? [] as $set) {
                $reps = self::intOrNull($set['reps'] ?? null, 500);
                $weight = self::floatOrNull($set['weight'] ?? null, 1000);
                $duration = self::intOrNull($set['duration'] ?? null, 14400);
                if ($reps === null && $weight === null && $duration === null) {
                    continue;
                }
                $rows[] = [
                    'exercise_id' => $exerciseId,
                    'set_number' => ++$number,
                    'reps' => $reps,
                    'weight_kg' => $weight,
                    'duration_sec' => $duration,
                ];
            }
        }

        $user->loadMissing('profile');
        $today = CarbonImmutable::now($user->profile?->timezone ?? config('app.timezone'))->toDateString();
        $pain = (bool) ($session['pain_reported'] ?? false);

        return DB::transaction(function () use ($user, $day, $session, $rows, $today, $pain): array {
            $log = $user->workoutLogs()->create([
                'plan_day_id' => $day->id,
                'performed_on' => $today,
                'duration_min' => self::intOrNull($session['duration_min'] ?? null, 600),
                'rpe' => self::intOrNull($session['rpe'] ?? null, 10),
                'pain_reported' => $pain,
                'pain_location' => $pain ? self::clean($session['pain_location'] ?? null, 32) : null,
                'notes' => self::clean($session['notes'] ?? null, 1000),
            ]);

            if ($rows !== []) {
                $log->sets()->createMany($rows);
            }

            return ['log' => $log, 'records' => $this->records->updateFromLog($user, $log)];
        });
    }

    private static function intOrNull(mixed $value, int $max): ?int
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }
        $int = (int) $value;

        return $int > 0 ? min($int, $max) : null;
    }

    private static function floatOrNull(mixed $value, float $max): ?float
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }
        $float = round((float) $value, 2);

        return $float > 0 ? min($float, $max) : null;
    }

    private static function clean(mixed $value, int $max): ?string
    {
        $text = trim(strip_tags((string) $value));

        return $text === '' ? null : mb_substr($text, 0, $max);
    }
}
