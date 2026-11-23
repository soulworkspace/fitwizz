<?php

declare(strict_types=1);

namespace App\Data;

/** Realistic range for first noticeable progress — never a promised date. */
final readonly class Timeline
{
    public function __construct(
        public int $minWeeks,
        public int $maxWeeks,
        public int $reviewEveryWeeks,
    ) {}
}
