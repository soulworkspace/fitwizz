<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MealLog extends Model
{
    public const TYPES = ['breakfast', 'lunch', 'dinner', 'snack'];

    protected $fillable = [
        'meal_type', 'description', 'voice_audio_path', 'meal_image_path', 'calories', 'protein_g', 'carbs_g',
        'fats_g', 'items', 'confidence', 'source', 'ai_advice', 'logged_at', 'ai_voice_log_id',
    ];

    protected function casts(): array
    {
        return [
            'calories' => 'integer',
            'protein_g' => 'float',
            'carbs_g' => 'float',
            'fats_g' => 'float',
            'items' => 'array',
            'logged_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function voiceLog(): BelongsTo
    {
        return $this->belongsTo(AiVoiceLog::class, 'ai_voice_log_id');
    }

    /** Meals of one local calendar day (logged_at is stored in app time). */
    public function scopeOnDay(Builder $query, string $date): void
    {
        $query->whereDate('logged_at', $date);
    }

    /** Guess the meal slot from the time of day when the user did not say it. */
    public static function typeForHour(int $hour): string
    {
        return match (true) {
            $hour < 11 => 'breakfast',
            $hour < 16 => 'lunch',
            $hour >= 18 && $hour < 23 => 'dinner',
            default => 'snack',
        };
    }

    public function imageUrl(): ?string
    {
        return $this->meal_image_path ? route('ai.media', ['kind' => 'meal', 'id' => $this->id, 'field' => 'image']) : null;
    }
}
