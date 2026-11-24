<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Feature;
use App\Services\Billing\Entitlements;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    protected $fillable = [];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime'];
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coach_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'member_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function calls(): HasMany
    {
        return $this->hasMany(VideoCall::class);
    }

    public function activeCall(): HasOne
    {
        return $this->hasOne(VideoCall::class)->ofMany(
            ['id' => 'max'],
            fn ($q) => $q->whereNull('ended_at')->where('started_at', '>=', now()->subHours(VideoCall::MAX_HOURS)),
        );
    }

    /** Get (or open) the single thread between a coach and a member. Caller must authorise first. */
    public static function between(User $coach, User $member): self
    {
        $existing = static::query()->where('coach_id', $coach->id)->where('member_id', $member->id)->first();
        if ($existing !== null) {
            return $existing;
        }

        try {
            $conversation = new static();
            $conversation->forceFill(['coach_id' => $coach->id, 'member_id' => $member->id])->save();

            return $conversation;
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            // Opened concurrently by the other participant.
            return static::query()->where('coach_id', $coach->id)->where('member_id', $member->id)->firstOrFail();
        }
    }

    public function hasParticipant(User $user): bool
    {
        return in_array($user->id, [$this->coach_id, $this->member_id], true);
    }

    public function otherParticipant(User $user): User
    {
        return $user->id === $this->coach_id ? $this->member : $this->coach;
    }

    /** Chat stays open only while the member keeps an active, consented link with the coach. */
    public function linkIsActive(): bool
    {
        return CoachClientLink::query()
            ->where('coach_id', $this->coach_id)
            ->where('client_id', $this->member_id)
            ->active()
            ->exists();
    }

    /** Messaging & calls are Pro features of the member's subscription. */
    public function isUnlocked(): bool
    {
        return app(Entitlements::class)->allows($this->member, Feature::CoachChat);
    }

    public function unreadFor(User $user): int
    {
        return $this->messages()->where('sender_id', '!=', $user->id)->whereNull('read_at')->count();
    }
}
