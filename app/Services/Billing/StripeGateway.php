<?php

declare(strict_types=1);

namespace App\Services\Billing;

use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Stripe Checkout via the REST API (no SDK dependency). */
final class StripeGateway
{
    /** @return array{id: string, url: string} */
    public function createCheckout(Subscription $sub, SubscriptionPlan $plan): array
    {
        try {
            $response = Http::asForm()
                ->withBasicAuth((string) config('services.stripe.secret'), '')
                ->timeout(20)
                ->post('https://api.stripe.com/v1/checkout/sessions', [
                    'mode' => 'payment',
                    'client_reference_id' => (string) $sub->id,
                    'customer_email' => $sub->user->email ?: null,
                    'locale' => app()->getLocale() === 'ar' ? 'auto' : 'en',
                    'success_url' => route('member.upgrade', ['status' => 'success']),
                    'cancel_url' => route('member.upgrade', ['status' => 'failed']),
                    'metadata' => ['subscription_id' => (string) $sub->id],
                    'line_items' => [[
                        'quantity' => 1,
                        'price_data' => [
                            'currency' => 'usd',
                            'unit_amount' => (int) round((float) $sub->amount * 100),
                            'product_data' => ['name' => 'FITWIZZ ' . $plan->name_en],
                        ],
                    ]],
                ]);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::warning('payment.gateway_unreachable', ['error' => $e->getMessage()]);
            throw new DomainException('pro.upgrade.errors.gateway');
        }

        if (! $response->successful() || ! $response->json('url')) {
            Log::warning('stripe.checkout_failed', ['status' => $response->status(), 'error' => $response->json('error.message')]);
            throw new DomainException('pro.upgrade.errors.gateway');
        }

        return ['id' => (string) $response->json('id'), 'url' => (string) $response->json('url')];
    }

    /** Verifies the `Stripe-Signature` header (v1 scheme, 5-minute tolerance). */
    public function verify(Request $request): bool
    {
        $secret = (string) config('services.stripe.webhook_secret');
        $header = (string) $request->header('Stripe-Signature');
        if ($secret === '' || $header === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $header) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($k === 't') {
                $timestamp = (int) $v;
            } elseif ($k === 'v1') {
                $signatures[] = $v;
            }
        }

        if ($timestamp === null || abs(time() - $timestamp) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $request->getContent(), $secret);
        foreach ($signatures as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }
}
