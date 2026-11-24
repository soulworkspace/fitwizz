<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Admins view uploaded CCP / BaridiMob receipts (private disk); owners may view their own. */
final class PaymentReceiptController extends Controller
{
    public function __invoke(Request $request, Subscription $subscription): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->id === $subscription->user_id, 403);
        abort_unless($subscription->receipt_path && Storage::disk('local')->exists($subscription->receipt_path), 404);

        return Storage::disk('local')->response($subscription->receipt_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
