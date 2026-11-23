<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ExperienceLevel;
use App\Enums\MovementPattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Exercise extends Model
{
    /** Contraindication tags shared with SafetyScreeningService. */
    public const TAGS = [
        'knee', 'lower_back', 'shoulder', 'wrist', 'ankle', 'hip', 'neck',
        'high_impact', 'heavy_axial_load', 'supine', 'max_effort',
    ];

    protected $fillable = [
        'slug', 'name_en', 'name_ar', 'pattern', 'primary_muscles', 'secondary_muscles',
        'equipment', 'level', 'is_low_impact', 'is_compound', 'contraindications',
        'default_sets', 'reps_min', 'reps_max', 'duration_sec', 'rest_sec', 'cues',
        'media_url', 'is_active',
    ];

    protected $attributes = [
        'secondary_muscles' => '[]',
        'equipment' => '[]',
        'contraindications' => '[]',
        'cues' => '{}',
    ];

    protected function casts(): array
    {
        return [
            'pattern' => MovementPattern::class,
            'level' => ExperienceLevel::class,
            'primary_muscles' => 'array',
            'secondary_muscles' => 'array',
            'equipment' => 'array',
            'contraindications' => 'array',
            'cues' => 'array',
            'is_low_impact' => 'boolean',
            'is_compound' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function name(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'ar' && $this->name_ar ? $this->name_ar : $this->name_en;
    }

    /** @return list<string> */
    public function cuesFor(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return $this->cues[$locale] ?? $this->cues['en'] ?? [];
    }

    /** @param list<string> $available */
    public function isAvailableWith(array $available): bool
    {
        return array_diff($this->equipment, $available) === [];
    }

    /** @param list<string> $blockedTags */
    public function isSafeFor(array $blockedTags): bool
    {
        return array_intersect($this->contraindications, $blockedTags) === [];
    }

    public function suits(ExperienceLevel $level): bool
    {
        return $this->level->rank() <= $level->rank();
    }

    public function isTimeBased(): bool
    {
        return $this->duration_sec !== null && $this->reps_max === null;
    }
}
