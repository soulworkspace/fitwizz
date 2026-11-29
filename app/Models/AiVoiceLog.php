<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One AI interaction (voice, typed command, meal analysis or body scan) — the audit trail of the AI coach. */
class AiVoiceLog extends Model
{
    public const TYPE_VOICE = 'voice';

    public const TYPE_TEXT = 'text';

    public const TYPE_MEAL_PHOTO = 'meal_photo';

    public const TYPE_MEAL_TEXT = 'meal_text';

    public const TYPE_BODY_SCAN = 'body_scan';

    protected $fillable = [
        'input_type', 'audio_path', 'audio_mime', 'duration_sec', 'transcript', 'transcript_lang', 'translation',
        'actions', 'results', 'reply_text', 'status', 'error', 'model', 'tokens', 'latency_ms',
    ];

    protected function casts(): array
    {
        return [
            'actions' => 'array',
            'results' => 'array',
            'duration_sec' => 'integer',
            'tokens' => 'integer',
            'latency_ms' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function meals(): HasMany
    {
        return $this->hasMany(MealLog::class);
    }

    public function audioUrl(): ?string
    {
        return $this->audio_path ? route('ai.media', ['kind' => 'voice', 'id' => $this->id, 'field' => 'audio']) : null;
    }
}
