<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GoalType;
use App\Enums\PlanSplit;
use App\Enums\PlanStatus;
use App\Enums\RiskLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkoutPlan extends Model
{
    protected $fillable = [
        'goal_id', 'safety_screening_id', 'split', 'goal_type', 'risk_level', 'strength_days',
        'cardio_sessions', 'status', 'starts_on', 'review_on', 'timeline_min_weeks',
        'timeline_max_weeks', 'review_every_weeks', 'generator_version', 'meta',
    ];

    protected $attributes = ['meta' => '{}'];

    protected function casts(): array
    {
        return [
            'split' => PlanSplit::class,
            'goal_type' => GoalType::class,
            'risk_level' => RiskLevel::class,
            'status' => PlanStatus::class,
            'starts_on' => 'immutable_date',
            'review_on' => 'immutable_date',
            'strength_days' => 'integer',
            'cardio_sessions' => 'integer',
            'timeline_min_weeks' => 'integer',
            'timeline_max_weeks' => 'integer',
            'review_every_weeks' => 'integer',
            'meta' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    public function safetyScreening(): BelongsTo
    {
        return $this->belongsTo(SafetyScreening::class);
    }

    public function days(): HasMany
    {
        return $this->hasMany(PlanDay::class)->orderBy('day_of_week');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', PlanStatus::Active->value);
    }

    /** Eager-load graph for plan view / PDF (zero N+1). */
    public function scopeWithFullGraph(Builder $query): void
    {
        $query->with(['goal', 'days.items.exercise', 'days.items.substitute']);
    }

    public function isReviewDue(): bool
    {
        return $this->review_on->isPast();
    }
}
