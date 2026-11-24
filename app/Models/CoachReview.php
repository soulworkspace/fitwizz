<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoachReview extends Model
{
    /** coach_id / member_id are set by the review action, never mass-assigned from input. */
    protected $fillable = ['rating', 'comment', 'is_visible'];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Keep coach_profiles.rating_avg / reviews_count in sync on every change.
        static::saved(fn (self $review) => CoachProfile::recalculateRatingFor($review->coach_id));
        static::deleted(fn (self $review) => CoachProfile::recalculateRatingFor($review->coach_id));
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coach_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'member_id');
    }

    public function scopeVisible(Builder $query): void
    {
        $query->where('is_visible', true);
    }
}
