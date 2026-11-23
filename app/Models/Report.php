<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    protected $fillable = ['workout_plan_id', 'locale', 'disk', 'path', 'snapshot', 'generated_at'];

    protected $hidden = ['disk', 'path'];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'generated_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function workoutPlan(): BelongsTo
    {
        return $this->belongsTo(WorkoutPlan::class);
    }
}
