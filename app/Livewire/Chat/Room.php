<?php

declare(strict_types=1);

namespace App\Livewire\Chat;

use App\Enums\Feature;
use App\Livewire\Concerns\InteractsWithUser;
use App\Models\ChatMessage;
use App\Models\CoachClientLink;
use App\Models\Conversation;
use App\Models\User;
use App\Models\VideoCall;
use App\Services\Billing\Entitlements;
use App\Services\Video\JitsiRoom;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Private coach ↔ member chat (text + photos) with one-click Jitsi video rooms.
 * Shared by both portals: the route passes the *other* participant as {peer}.
 * Near-real-time via visible-tab polling (works on shared hosting without a WebSocket server).
 */
#[Layout('layouts.app')]
final class Room extends Component
{
    use InteractsWithUser;
    use WithFileUploads;

    private const PAGE = 40;

    #[Locked]
    public int $conversationId;

    #[Locked]
    public int $peerId;

    #[Validate('nullable|string|max:2000')]
    public string $body = '';

    /** @var TemporaryUploadedFile|null */
    #[Validate('nullable|image|mimes:jpg,jpeg,png,webp|max:5120')]
    public $photo = null;

    public int $limit = self::PAGE;

    public function mount(?User $peer = null): void
    {
        $me = $this->user();

        if ($me->isCoach()) {
            abort_if($peer === null || ! $peer->exists, 404);
            $coach = $me;
            $member = $peer;
        } else {
            $member = $me;
            $coach = $peer?->exists ? $peer : $me->coaches()->orderByPivot('consent_granted_at', 'desc')->first();
            if ($coach === null) {
                abort(redirect()->route('member.coach')->with('error', __('pro.chat.no_coach')));
            }
        }

        $linked = CoachClientLink::query()
            ->where('coach_id', $coach->id)->where('client_id', $member->id)->active()->exists();
        abort_unless($linked, 404);

        $conversation = Conversation::between($coach, $member);
        $this->conversationId = $conversation->id;
        $this->peerId = $me->id === $coach->id ? $member->id : $coach->id;
    }

    private function conversation(): Conversation
    {
        $c = Conversation::query()->with(['coach', 'member', 'activeCall'])->findOrFail($this->conversationId);
        abort_unless($c->hasParticipant($this->user()), 403);

        return $c;
    }

    public function send(): void
    {
        $this->validate();
        $c = $this->conversation();

        if (! $this->canWrite($c)) {
            $this->toast(__('pro.chat.locked_short'), 'error');

            return;
        }

        if (trim($this->body) === '' && $this->photo === null) {
            return;
        }

        $key = 'chat:' . $this->user()->id;
        if (RateLimiter::tooManyAttempts($key, 30)) {
            $this->toast(__('pro.chat.slow_down'), 'error');

            return;
        }
        RateLimiter::hit($key, 60);

        $message = new ChatMessage();
        $message->forceFill([
            'conversation_id' => $c->id,
            'sender_id' => $this->user()->id,
            'type' => $this->photo ? ChatMessage::TYPE_IMAGE : ChatMessage::TYPE_TEXT,
            'body' => trim($this->body) !== '' ? trim($this->body) : null,
            'image_path' => $this->photo?->store('chat/' . $c->id, 'local'),
        ])->save();

        $c->forceFill(['last_message_at' => now()])->save();

        $this->reset('body', 'photo');
        $this->dispatch('chat-scroll');
    }

    public function removePhoto(): void
    {
        $this->reset('photo');
    }

    public function loadOlder(): void
    {
        $this->limit = min($this->limit + self::PAGE, 400);
    }

    /* ---------------------------------------------------------------
     | Video calls (Jitsi Meet)
     |--------------------------------------------------------------- */

    public function startCall(): void
    {
        $c = $this->conversation();
        if (! $this->canWrite($c) || ! app(Entitlements::class)->allows($c->member, Feature::VideoCalls)) {
            $this->toast(__('pro.chat.calls_locked'), 'error');

            return;
        }

        $call = $c->activeCall;
        if ($call === null) {
            $call = VideoCall::open($c, $this->user());

            $msg = new ChatMessage();
            $msg->forceFill([
                'conversation_id' => $c->id,
                'sender_id' => $this->user()->id,
                'type' => ChatMessage::TYPE_CALL,
                'video_call_id' => $call->id,
            ])->save();
            $c->forceFill(['last_message_at' => now()])->save();
        }

        $this->openCall($call);
    }

    public function joinCall(int $callId): void
    {
        $call = VideoCall::query()->where('conversation_id', $this->conversationId)->find($callId);
        if ($call === null || ! $call->isLive() || ! $this->canWrite($this->conversation())) {
            $this->toast(__('pro.chat.call_ended'), 'error');

            return;
        }

        $this->openCall($call);
    }

    public function endCall(int $callId): void
    {
        VideoCall::query()->where('conversation_id', $this->conversationId)->find($callId)?->end();
    }

    private function openCall(VideoCall $call): void
    {
        $me = $this->user();
        $opts = app(JitsiRoom::class)->optionsFor($call, $me, moderator: $me->id === $this->conversation()->coach_id);

        $this->dispatch(
            'open-call',
            callId: $call->id,
            domain: $opts['domain'],
            script: $opts['script'],
            room: $opts['room'],
            jwt: $opts['jwt'],
            name: $me->name,
            lang: app()->getLocale(),
        );
    }

    private function canWrite(Conversation $c): bool
    {
        return $c->linkIsActive() && $c->isUnlocked();
    }

    public function render(): View
    {
        $c = $this->conversation();
        $me = $this->user();

        // Mark the peer's messages as read (cheap: indexed, only unread rows).
        $c->messages()->where('sender_id', '!=', $me->id)->whereNull('read_at')->update(['read_at' => now()]);

        $messages = $c->messages()->with('videoCall')->latest('id')->limit($this->limit + 1)->get();
        $hasOlder = $messages->count() > $this->limit;

        return view('livewire.chat.room', [
            'conversation' => $c,
            'peer' => $c->otherParticipant($me),
            'me' => $me,
            'messages' => $messages->take($this->limit)->reverse()->values(),
            'hasOlder' => $hasOlder,
            'unlocked' => $c->isUnlocked(),
            'linkActive' => $c->linkIsActive(),
            'callsAllowed' => app(Entitlements::class)->allows($c->member, Feature::VideoCalls),
            'activeCall' => $c->activeCall,
            'isCoach' => $me->id === $c->coach_id,
        ])->title(__('pro.chat.title'));
    }
}
