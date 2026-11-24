<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class VideoCall extends Model
{
    /** A room left open longer than this is treated as finished. */
    public const MAX_HOURS = 2;

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function starter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    public static function open(Conversation $conversation, User $starter): self
    {
        $call = new static();
        $call->forceFill([
            'conversation_id' => $conversation->id,
            'started_by' => $starter->id,
            'provider' => 'jitsi',
            // 40 random chars: the room cannot be guessed or enumerated.
            'room_name' => 'FitwizzCoach' . Str::random(40),
            'started_at' => now(),
        ])->save();

        return $call;
    }

    public function isLive(): bool
    {
        return $this->ended_at === null && $this->started_at->gt(now()->subHours(self::MAX_HOURS));
    }

    public function end(): void
    {
        if ($this->ended_at === null) {
            $this->forceFill(['ended_at' => now()])->save();
        }
    }
}
