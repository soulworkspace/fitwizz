<?php

declare(strict_types=1);

namespace App\Services\Billing;

use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Chargily Pay V2 (EDAHABIA / CIB) — https://dev.chargily.com/pay-v2 */
final class ChargilyGateway
{
    /** @return array{id: string, url: string} */
    public function createCheckout(Subscription $sub, SubscriptionPlan $plan): array
    {
        try {
            $response = Http::withToken((string) config('services.chargily.secret'))
                ->acceptJson()
                ->timeout(20)
                ->post($this->baseUrl() . '/checkouts', [
                    'amount' => (int) round((float) $sub->amount),
                    'currency' => 'dzd',
                    'success_url' => route('member.upgrade', ['status' => 'success']),
                    'failure_url' => route('member.upgrade', ['status' => 'failed']),
                    'webhook_endpoint' => route('webhooks.chargily'),
                    'locale' => app()->getLocale() === 'ar' ? 'ar' : 'en',
                    'description' => 'FITWIZZ ' . $plan->name_en,
                    'metadata' => ['subscription_id' => (string) $sub->id],
                ]);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::warning('payment.gateway_unreachable', ['error' => $e->getMessage()]);
            throw new DomainException('pro.upgrade.errors.gateway');
        }

        if (! $response->successful() || ! $response->json('checkout_url')) {
            Log::warning('chargily.checkout_failed', ['status' => $response->status(), 'body' => $response->json()]);
            throw new DomainException('pro.upgrade.errors.gateway');
        }

        return ['id' => (string) $response->json('id'), 'url' => (string) $response->json('checkout_url')];
    }

    /** Chargily signs the raw body with HMAC-SHA256 using the secret key (header: `signature`). */
    public function verify(Request $request): bool
    {
        $signature = (string) $request->header('signature');
        $secret = (string) config('services.chargily.secret');

        return $signature !== '' && $secret !== ''
            && hash_equals(hash_hmac('sha256', $request->getContent(), $secret), $signature);
    }

    private function baseUrl(): string
    {
        return config('services.chargily.mode') === 'live'
            ? 'https://pay.chargily.net/api/v2'
            : 'https://pay.chargily.net/test/api/v2';
    }
}
