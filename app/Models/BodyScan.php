<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BodyScan extends Model
{
    public const VIEWS = ['front', 'side', 'back'];

    protected $fillable = [
        'front_image_path', 'side_image_path', 'back_image_path', 'weight_kg', 'body_fat_pct_estimate',
        'ai_analysis_json', 'ai_feedback_text', 'recommended_calories', 'status', 'scanned_at',
    ];

    protected function casts(): array
    {
        return [
            'weight_kg' => 'float',
            'body_fat_pct_estimate' => 'float',
            'ai_analysis_json' => 'array',
            'recommended_calories' => 'integer',
            'scanned_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function imageUrl(string $view): ?string
    {
        $field = $view . '_image_path';

        return $this->{$field} ? route('ai.media', ['kind' => 'scan', 'id' => $this->id, 'field' => $view]) : null;
    }

    public function previous(): ?self
    {
        return static::query()->where('user_id', $this->user_id)
            ->where('status', 'analyzed')
            ->where('scanned_at', '<', $this->scanned_at)
            ->latest('scanned_at')->first();
    }
}
