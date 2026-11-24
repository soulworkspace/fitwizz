<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ExperienceLevel;
use App\Enums\MovementPattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Exercise extends Model
{
    /** Contraindication tags shared with SafetyScreeningService. */
    public const TAGS = [
        'knee', 'lower_back', 'shoulder', 'wrist', 'ankle', 'hip', 'neck',
        'high_impact', 'heavy_axial_load', 'supine', 'max_effort',
    ];

    /** 1..5 difficulty scale shown as stars / admin select. */
    public const DIFFICULTIES = [1, 2, 3, 4, 5];

    protected $fillable = [
        'slug', 'name_en', 'name_ar', 'pattern', 'primary_muscles', 'secondary_muscles',
        'equipment', 'level', 'difficulty', 'is_low_impact', 'is_compound', 'contraindications',
        'default_sets', 'reps_min', 'reps_max', 'duration_sec', 'rest_sec', 'cues',
        'media_url', 'video_url', 'video_path', 'muscle_image',
        'instructions_en', 'instructions_ar', 'common_mistakes_en', 'common_mistakes_ar',
        'is_active',
    ];

    protected $attributes = [
        'secondary_muscles' => '[]',
        'equipment' => '[]',
        'contraindications' => '[]',
        'cues' => '{}',
        'difficulty' => 2,
    ];

    protected function casts(): array
    {
        return [
            'pattern' => MovementPattern::class,
            'level' => ExperienceLevel::class,
            'difficulty' => 'integer',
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

    /* ---------------------------------------------------------------
     | Visual library
     |--------------------------------------------------------------- */

    public function instructions(?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();

        return $locale === 'ar' ? ($this->instructions_ar ?: $this->instructions_en) : ($this->instructions_en ?: $this->instructions_ar);
    }

    public function commonMistakes(?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();

        return $locale === 'ar' ? ($this->common_mistakes_ar ?: $this->common_mistakes_en) : ($this->common_mistakes_en ?: $this->common_mistakes_ar);
    }

    public function muscleImageUrl(): ?string
    {
        return $this->muscle_image ? Storage::disk('public')->url($this->muscle_image) : null;
    }

    public function hasVideo(): bool
    {
        return filled($this->video_path) || filled($this->video_url);
    }

    /** Uploaded file wins over a link. Returns null for embeddable (iframe) links. */
    public function videoFileUrl(): ?string
    {
        if ($this->video_path) {
            return Storage::disk('public')->url($this->video_path);
        }

        if ($this->video_url && preg_match('/\.(mp4|webm|ogg|mov)(\?.*)?$/i', $this->video_url)) {
            return $this->video_url;
        }

        return null;
    }

    /** Privacy-friendly embed URL for YouTube / Vimeo links, or null. */
    public function videoEmbedUrl(): ?string
    {
        $url = (string) $this->video_url;
        if ($url === '' || $this->video_path) {
            return null;
        }

        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0&modestbranding=1';
        }

        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
            return 'https://player.vimeo.com/video/' . $m[1] . '?dnt=1';
        }

        return null;
    }
}
