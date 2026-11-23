<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\RiskLevel;
use Carbon\CarbonImmutable;

final readonly class SafetyAssessment
{
    /**
     * @param array<string, mixed> $answers  sanitized questionnaire
     * @param list<string> $flags            reason codes (translation keys under safety.flags.*)
     * @param list<string> $contraindications exercise tags to exclude
     */
    public function __construct(
        public array $answers,
        public RiskLevel $risk,
        public array $flags,
        public array $contraindications,
        public bool $supplementsRestricted,
        public bool $isMinor,
        public CarbonImmutable $expiresAt,
    ) {}

    public function referralRequired(): bool
    {
        return $this->risk === RiskLevel::Referral;
    }
}
