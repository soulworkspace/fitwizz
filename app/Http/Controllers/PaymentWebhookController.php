<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\Subscription;
use App\Services\Billing\ChargilyGateway;
use App\Services\Billing\StripeGateway;
use App\Services\Billing\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Server-to-server payment confirmations. CSRF-exempt (bootstrap/app.php), signature-verified. */
final class PaymentWebhookController extends Controller
{
    public function __construct(private readonly SubscriptionService $subscriptions) {}

    public function chargily(Request $request, ChargilyGateway $gateway): JsonResponse
    {
        if (! $gateway->verify($request)) {
            Log::warning('chargily.webhook.bad_signature');

            return response()->json(['ok' => false], 403);
        }

        $type = (string) $request->json('type');
        $checkoutId = (string) $request->json('data.id');
        $sub = $this->find(PaymentMethod::Chargily, $checkoutId);

        if ($sub !== null) {
            if ($type === 'checkout.paid' && (int) $request->json('data.amount') >= (int) round((float) $sub->amount)) {
                $this->subscriptions->activate($sub);
            } elseif (in_array($type, ['checkout.failed', 'checkout.canceled', 'checkout.expired'], true)) {
                $this->subscriptions->markFailed($sub);
            }
        }

        return response()->json(['ok' => true]);
    }

    public function stripe(Request $request, StripeGateway $gateway): JsonResponse
    {
        if (! $gateway->verify($request)) {
            Log::warning('stripe.webhook.bad_signature');

            return response()->json(['ok' => false], 400);
        }

        $type = (string) $request->json('type');
        $session = (array) $request->json('data.object');
        $sub = $this->find(PaymentMethod::Stripe, (string) ($session['id'] ?? ''));

        if ($sub !== null) {
            if (in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)
                && ($session['payment_status'] ?? null) === 'paid') {
                $this->subscriptions->activate($sub);
            } elseif (in_array($type, ['checkout.session.expired', 'checkout.session.async_payment_failed'], true)) {
                $this->subscriptions->markFailed($sub);
            }
        }

        return response()->json(['ok' => true]);
    }

    private function find(PaymentMethod $method, string $ref): ?Subscription
    {
        if ($ref === '') {
            return null;
        }

        return Subscription::query()
            ->where('payment_method', $method->value)
            ->where('provider_ref', $ref)
            ->first();
    }
}
