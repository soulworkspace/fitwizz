<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SetLog extends Model
{
    protected $fillable = ['exercise_id', 'set_number', 'reps', 'weight_kg', 'duration_sec'];

    protected function casts(): array
    {
        return [
            'set_number' => 'integer',
            'reps' => 'integer',
            'weight_kg' => 'float',
            'duration_sec' => 'integer',
        ];
    }

    public function workoutLog(): BelongsTo
    {
        return $this->belongsTo(WorkoutLog::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    /** Epley estimate; unreliable above 10 reps, so null there. */
    public function estimatedOneRepMax(): ?float
    {
        if (! $this->weight_kg || ! $this->reps || $this->reps > 10) {
            return null;
        }

        return round($this->weight_kg * (1 + $this->reps / 30), 2);
    }
}
