<?php

declare(strict_types=1);

namespace App\Exceptions;

use DomainException;

/** Thrown when automatic prescription must not proceed. UI renders __($e->translationKey()). */
final class SafetyGateException extends DomainException
{
    /** @param list<string> $flags */
    private function __construct(public readonly string $reason, public readonly array $flags = [])
    {
        parent::__construct("Safety gate: {$reason}");
    }

    public static function profileIncomplete(): self
    {
        return new self('profile_incomplete');
    }

    public static function screeningMissing(): self
    {
        return new self('screening_missing');
    }

    public static function screeningExpired(): self
    {
        return new self('screening_expired');
    }

    /** @param list<string> $flags */
    public static function referralRequired(array $flags): self
    {
        return new self('referral_required', $flags);
    }

    public function translationKey(): string
    {
        return "safety.gate.{$this->reason}";
    }
}
