<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SessionPhase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanDayExercise extends Model
{
    protected $fillable = [
        'exercise_id', 'substitute_exercise_id', 'phase', 'position', 'sets',
        'reps_min', 'reps_max', 'duration_sec', 'rest_sec', 'intensity',
    ];

    protected function casts(): array
    {
        return [
            'phase' => SessionPhase::class,
            'position' => 'integer',
            'sets' => 'integer',
            'reps_min' => 'integer',
            'reps_max' => 'integer',
            'duration_sec' => 'integer',
            'rest_sec' => 'integer',
        ];
    }

    public function day(): BelongsTo
    {
        return $this->belongsTo(PlanDay::class, 'plan_day_id');
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    public function substitute(): BelongsTo
    {
        return $this->belongsTo(Exercise::class, 'substitute_exercise_id');
    }

    /** "3 × 8–12" or "3 × 30s" or "20 min". */
    public function prescriptionLabel(): string
    {
        if ($this->sets === null && $this->duration_sec !== null) {
            return intdiv($this->duration_sec, 60) . ' min';
        }
        $volume = $this->reps_max !== null
            ? ($this->reps_min === $this->reps_max ? (string) $this->reps_max : "{$this->reps_min}–{$this->reps_max}")
            : "{$this->duration_sec}s";

        return "{$this->sets} × {$volume}";
    }
}
