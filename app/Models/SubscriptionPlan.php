<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PlanTier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A purchasable membership (table `plans`). Named SubscriptionPlan to avoid confusion with WorkoutPlan. */
class SubscriptionPlan extends Model
{
    protected $table = 'plans';

    protected $fillable = [
        'slug', 'name_ar', 'name_en', 'tier', 'price_dzd', 'price_usd', 'duration_days',
        'highlights', 'is_featured', 'is_active', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'tier' => PlanTier::class,
            'price_dzd' => 'integer',
            'price_usd' => 'decimal:2',
            'duration_days' => 'integer',
            'highlights' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'plan_id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort');
    }

    public function name(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'ar' ? $this->name_ar : $this->name_en;
    }

    /** @return list<string> */
    public function highlightsFor(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return $this->highlights[$locale] ?? $this->highlights['en'] ?? [];
    }

    public function monthlyEquivalentDzd(): int
    {
        return (int) round($this->price_dzd / max(1, $this->duration_days / 30));
    }
}
