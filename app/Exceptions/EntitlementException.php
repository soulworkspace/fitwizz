<?php

declare(strict_types=1);

namespace App\Exceptions;

use DomainException;

final class EntitlementException extends DomainException
{
    private function __construct(public readonly string $reason)
    {
        parent::__construct("Entitlement: {$reason}");
    }

    public static function featureLocked(string $feature): self
    {
        return new self("feature_locked.{$feature}");
    }

    public static function regenerationLimit(): self
    {
        return new self('regeneration_limit');
    }

    public function translationKey(): string
    {
        return "billing.{$this->reason}";
    }
}
