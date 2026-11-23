<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum RiskLevel: string
{
    use HasLabel;

    case Clear = 'clear';       // standard starter plan
    case Caution = 'caution';   // conservative plan: low impact, no max effort
    case Referral = 'referral'; // no auto-prescription until clinician clearance

    public function severity(): int
    {
        return match ($this) {
            self::Clear => 0,
            self::Caution => 1,
            self::Referral => 2,
        };
    }

    public function max(self $other): self
    {
        return $other->severity() > $this->severity() ? $other : $this;
    }
}
