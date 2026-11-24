<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Streams a chat image from the private disk to the two conversation participants only. */
final class ChatImageController extends Controller
{
    public function __invoke(Request $request, ChatMessage $message): StreamedResponse
    {
        $conversation = $message->conversation;
        abort_unless($conversation !== null && $conversation->hasParticipant($request->user()), 404);
        abort_unless($message->image_path && Storage::disk('local')->exists($message->image_path), 404);

        return Storage::disk('local')->response($message->image_path, null, [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
