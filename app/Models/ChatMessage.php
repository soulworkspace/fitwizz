<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    public const TYPE_TEXT = 'text';

    public const TYPE_IMAGE = 'image';

    public const TYPE_CALL = 'call';

    protected $fillable = ['type', 'body', 'image_path', 'video_call_id'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function videoCall(): BelongsTo
    {
        return $this->belongsTo(VideoCall::class);
    }

    /** Images live on the private disk and are streamed by ChatImageController after an auth check. */
    public function imageUrl(): ?string
    {
        return $this->image_path ? route('chat.image', $this) : null;
    }
}
