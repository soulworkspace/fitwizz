<?php

declare(strict_types=1);

namespace App\Livewire\Billing;

use App\Enums\Feature;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Livewire\Concerns\InteractsWithUser;
use App\Models\SubscriptionPlan;
use App\Services\Billing\SubscriptionService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** "Upgrade to Pro": plan picker + Chargily / Stripe checkout or CCP / BaridiMob transfer with receipt. */
#[Layout('layouts.app')]
final class Upgrade extends Component
{
    use InteractsWithUser;
    use WithFileUploads;

    /** Feature that sent the user here (shown as context). */
    #[Url(as: 'feature')]
    public string $lockedFeature = '';

    /** Return status from an online gateway: success | failed. */
    #[Url(as: 'status')]
    public string $returnStatus = '';

    public ?int $planId = null;

    public string $method = '';

    /** @var TemporaryUploadedFile|null */
    public $receipt = null;

    public string $payerName = '';

    public string $transferRef = '';

    public function mount(): void
    {
        $plans = SubscriptionPlan::query()->active()->get();
        $this->planId = ($plans->firstWhere('is_featured', true) ?? $plans->first())?->id;
        $this->method = collect(PaymentMethod::cases())->first(fn (PaymentMethod $m) => $m->isEnabled())?->value ?? '';
        $this->payerName = $this->user()->name;
    }

    public function choosePlan(int $id): void
    {
        $this->planId = $id;
    }

    public function chooseMethod(string $method): void
    {
        $m = PaymentMethod::tryFrom($method);
        if ($m?->isEnabled()) {
            $this->method = $m->value;
            $this->resetValidation();
        }
    }

    public function subscribe(SubscriptionService $service): void
    {
        $user = $this->user();
        $plan = SubscriptionPlan::query()->active()->find($this->planId);
        $method = PaymentMethod::tryFrom($this->method);

        if ($plan === null || $method === null || ! $method->isEnabled()) {
            $this->toast(__('pro.upgrade.errors.invalid_method'), 'error');

            return;
        }

        if (RateLimiter::tooManyAttempts('subscribe:' . $user->id, 6)) {
            $this->toast(__('pro.chat.slow_down'), 'error');

            return;
        }
        RateLimiter::hit('subscribe:' . $user->id, 300);

        try {
            if ($method->isManual()) {
                $this->validate([
                    'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
                    'payerName' => ['required', 'string', 'max:120'],
                    'transferRef' => ['nullable', 'string', 'max:120'],
                ], [], [
                    'receipt' => __('pro.upgrade.receipt'),
                    'payerName' => __('pro.upgrade.payer_name'),
                    'transferRef' => __('pro.upgrade.transfer_ref'),
                ]);

                $service->startManual($user, $plan, $method, $this->receipt, $this->payerName, $this->transferRef);
                $this->reset('receipt', 'transferRef');
                $this->toast(__('pro.upgrade.manual_submitted'));

                return;
            }

            $url = $service->startOnline($user, $plan, $method);
            $this->redirect($url);
        } catch (DomainException $e) {
            $this->toast(__($e->getMessage()), 'error');
        }
    }

    public function render(): View
    {
        $user = $this->user();
        $plans = SubscriptionPlan::query()->active()->get();

        return view('livewire.billing.upgrade', [
            'plans' => $plans,
            'selected' => $plans->firstWhere('id', $this->planId),
            'methods' => collect(PaymentMethod::cases())->filter(fn (PaymentMethod $m) => $m->isEnabled())->values(),
            'methodEnum' => PaymentMethod::tryFrom($this->method),
            'tier' => $user->effectiveTier(),
            'expiresAt' => $user->plan_tier_expires_at,
            'pending' => $user->subscriptions()->where('status', SubscriptionStatus::Pending->value)
                ->whereIn('payment_method', [PaymentMethod::Ccp->value, PaymentMethod::BaridiMob->value])
                ->with('plan')->latest('id')->first(),
            'history' => $user->subscriptions()->with('plan')->latest('id')->limit(5)->get(),
            'features' => Feature::proHighlights(),
            'manual' => config('fitwizz.manual_payment'),
        ])->title(__('pro.upgrade.title'));
    }
}
