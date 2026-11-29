<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AiVoiceLog;
use App\Models\BodyScan;
use App\Models\MealLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Streams private AI media (voice recordings, meal photos, body-scan photos) to their owner or an admin only. */
final class AiMediaController extends Controller
{
    public function __invoke(Request $request, string $kind, int $id, string $field): StreamedResponse
    {
        [$ownerId, $path] = match ($kind) {
            'voice' => (fn ($m) => [$m->user_id, $field === 'audio' ? $m->audio_path : null])(AiVoiceLog::query()->findOrFail($id)),
            'meal' => (fn ($m) => [$m->user_id, $field === 'image' ? $m->meal_image_path : ($field === 'audio' ? $m->voice_audio_path : null)])(MealLog::query()->findOrFail($id)),
            'scan' => (fn ($m) => [$m->user_id, in_array($field, BodyScan::VIEWS, true) ? $m->{$field . '_image_path'} : null])(BodyScan::query()->findOrFail($id)),
            default => abort(404),
        };

        $user = $request->user();
        abort_unless($user->id === $ownerId || $user->isAdmin(), 403);
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
