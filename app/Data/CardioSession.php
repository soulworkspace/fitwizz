<?php

declare(strict_types=1);

namespace App\Data;

final readonly class CardioSession
{
    public function __construct(
        public bool $intervals,
        public int $minutes,
        public string $intensity,   // zone_2 | rpe_7_intervals
        public bool $lowImpactOnly,
    ) {}

    public function asFinisher(): self
    {
        return new self(false, min($this->minutes, 15), 'zone_2', $this->lowImpactOnly);
    }
}
