<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkoutLog extends Model
{
    protected $fillable = [
        'plan_day_id', 'performed_on', 'duration_min', 'rpe', 'pain_reported', 'pain_location', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'performed_on' => 'immutable_date',
            'duration_min' => 'integer',
            'rpe' => 'integer',
            'pain_reported' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function planDay(): BelongsTo
    {
        return $this->belongsTo(PlanDay::class);
    }

    public function sets(): HasMany
    {
        return $this->hasMany(SetLog::class)->orderBy('exercise_id')->orderBy('set_number');
    }
}
