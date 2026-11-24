<?php

declare(strict_types=1);

namespace App\Services\Billing;

use App\Enums\PaymentMethod;
use App\Enums\PlanTier;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/** Single place where subscriptions change state and where users.plan_tier is granted or revoked. */
final class SubscriptionService
{
    public function __construct(
        private readonly ChargilyGateway $chargily,
        private readonly StripeGateway $stripe,
    ) {}

    /** Manual CCP / BaridiMob transfer: creates a pending subscription awaiting admin approval. */
    public function startManual(
        User $user,
        SubscriptionPlan $plan,
        PaymentMethod $method,
        UploadedFile $receipt,
        ?string $payerName,
        ?string $transferRef,
    ): Subscription {
        if (! $method->isManual()) {
            throw new DomainException('pro.upgrade.errors.invalid_method');
        }

        $this->guardNoPendingManual($user);

        $path = $receipt->store('receipts/' . $user->id, 'local');

        $sub = $this->newPending($user, $plan, $method, (float) $plan->price_dzd, 'DZD');
        $sub->forceFill([
            'receipt_path' => $path,
            'payer_name' => $payerName ?: null,
            'transfer_ref' => $transferRef ?: null,
        ])->save();

        return $sub;
    }

    /** Online gateway: creates a pending subscription and returns the hosted checkout URL. */
    public function startOnline(User $user, SubscriptionPlan $plan, PaymentMethod $method): string
    {
        return match ($method) {
            PaymentMethod::Chargily => $this->startChargily($user, $plan),
            PaymentMethod::Stripe => $this->startStripe($user, $plan),
            default => throw new DomainException('pro.upgrade.errors.invalid_method'),
        };
    }

    private function startChargily(User $user, SubscriptionPlan $plan): string
    {
        $sub = $this->newPending($user, $plan, PaymentMethod::Chargily, (float) $plan->price_dzd, 'DZD');
        $checkout = $this->chargily->createCheckout($sub, $plan);
        $sub->forceFill(['provider_ref' => $checkout['id']])->save();

        return $checkout['url'];
    }

    private function startStripe(User $user, SubscriptionPlan $plan): string
    {
        if ($plan->price_usd === null) {
            throw new DomainException('pro.upgrade.errors.invalid_method');
        }

        $sub = $this->newPending($user, $plan, PaymentMethod::Stripe, (float) $plan->price_usd, 'USD');
        $session = $this->stripe->createCheckout($sub, $plan);
        $sub->forceFill(['provider_ref' => $session['id']])->save();

        return $session['url'];
    }

    /**
     * Activate a pending subscription (admin approval or paid webhook). Idempotent.
     * Renewals stack: a new period starts when the current paid period ends.
     */
    public function activate(Subscription $subscription, ?User $reviewer = null, ?string $note = null): Subscription
    {
        return DB::transaction(function () use ($subscription, $reviewer, $note): Subscription {
            /** @var Subscription $sub */
            $sub = Subscription::query()->lockForUpdate()->findOrFail($subscription->id);
            if ($sub->status !== SubscriptionStatus::Pending) {
                return $sub;
            }

            /** @var User $user */
            $user = User::query()->lockForUpdate()->findOrFail($sub->user_id);
            $plan = $sub->plan;

            $currentEnd = Subscription::query()->where('user_id', $user->id)->currentlyActive()->max('ends_at');
            $startsAt = $currentEnd !== null && now()->lt($currentEnd) ? \Illuminate\Support\Carbon::parse($currentEnd) : now();
            $endsAt = $startsAt->copy()->addDays($plan->duration_days);

            $sub->forceFill([
                'status' => SubscriptionStatus::Active,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'reviewed_by' => $reviewer?->id,
                'reviewed_at' => $reviewer ? now() : null,
                'admin_note' => $note ?? $sub->admin_note,
            ])->save();

            // Never downgrade a Coach-tier account by selling it Premium.
            $tier = $user->plan_tier === PlanTier::Coach ? PlanTier::Coach : $plan->tier;
            $user->forceFill([
                'plan_tier' => $tier,
                'plan_tier_expires_at' => $endsAt,
            ])->save();

            Log::info('subscription.activated', ['subscription' => $sub->id, 'user' => $user->id, 'method' => $sub->payment_method->value]);

            return $sub;
        });
    }

    public function reject(Subscription $subscription, User $reviewer, ?string $note): void
    {
        if (! $subscription->isPending()) {
            return;
        }

        $subscription->forceFill([
            'status' => SubscriptionStatus::Rejected,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'admin_note' => $note,
        ])->save();
    }

    /** Gateway reported a failed / expired checkout. */
    public function markFailed(Subscription $subscription): void
    {
        if ($subscription->isPending()) {
            $subscription->forceFill(['status' => SubscriptionStatus::Cancelled])->save();
        }
    }

    /** Scheduled: close finished periods and drop the tier when nothing else is active. */
    public function expireDue(): int
    {
        $due = Subscription::query()
            ->where('status', SubscriptionStatus::Active->value)
            ->where('ends_at', '<=', now())
            ->get();

        foreach ($due as $sub) {
            $sub->forceFill(['status' => SubscriptionStatus::Expired])->save();

            $stillActive = Subscription::query()->where('user_id', $sub->user_id)->currentlyActive()->exists();
            $user = $sub->user;
            if (! $stillActive && $user !== null && $user->plan_tier !== PlanTier::Coach) {
                $user->forceFill(['plan_tier' => PlanTier::Free, 'plan_tier_expires_at' => null])->save();
            }
        }

        // Abandoned online checkouts older than a day.
        Subscription::query()
            ->where('status', SubscriptionStatus::Pending->value)
            ->whereIn('payment_method', [PaymentMethod::Chargily->value, PaymentMethod::Stripe->value])
            ->where('created_at', '<', now()->subDay())
            ->update(['status' => SubscriptionStatus::Cancelled->value]);

        return $due->count();
    }

    public function deleteReceipt(Subscription $subscription): void
    {
        if ($subscription->receipt_path) {
            Storage::disk('local')->delete($subscription->receipt_path);
        }
    }

    private function guardNoPendingManual(User $user): void
    {
        $pending = $user->subscriptions()
            ->where('status', SubscriptionStatus::Pending->value)
            ->whereIn('payment_method', [PaymentMethod::Ccp->value, PaymentMethod::BaridiMob->value])
            ->exists();

        if ($pending) {
            throw new DomainException('pro.upgrade.errors.pending_exists');
        }
    }

    private function newPending(User $user, SubscriptionPlan $plan, PaymentMethod $method, float $amount, string $currency): Subscription
    {
        $sub = new Subscription();
        $sub->forceFill([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Pending,
            'payment_method' => $method,
            'amount' => $amount,
            'currency' => $currency,
        ])->save();

        return $sub;
    }
}
