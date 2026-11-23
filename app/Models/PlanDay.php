<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DayType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanDay extends Model
{
    protected $fillable = ['day_of_week', 'type', 'focus', 'target_minutes'];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'type' => DayType::class,
            'target_minutes' => 'integer',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(WorkoutPlan::class, 'workout_plan_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PlanDayExercise::class)->orderBy('position');
    }

    public function workoutLogs(): HasMany
    {
        return $this->hasMany(WorkoutLog::class);
    }
}
