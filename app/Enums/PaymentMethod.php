<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case Chargily = 'chargily';    // EDAHABIA / CIB (Algeria), online
    case Stripe = 'stripe';        // international cards, online
    case Ccp = 'ccp';              // Algérie Poste transfer, manual receipt
    case BaridiMob = 'baridimob';  // BaridiMob transfer, manual receipt

    public function label(): string
    {
        return __('pro.payment_method.' . $this->value);
    }

    public function isManual(): bool
    {
        return in_array($this, [self::Ccp, self::BaridiMob], true);
    }

    /** Online gateways only appear when their keys are configured. */
    public function isEnabled(): bool
    {
        return match ($this) {
            self::Chargily => filled(config('services.chargily.secret')),
            self::Stripe => filled(config('services.stripe.secret')),
            self::Ccp => filled(config('fitwizz.manual_payment.ccp_account')),
            self::BaridiMob => filled(config('fitwizz.manual_payment.baridimob_rip')),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
