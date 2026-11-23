<?php

declare(strict_types=1);

namespace App\Data;

final readonly class Prescription
{
    public function __construct(
        public ?int $sets,
        public ?int $repsMin,
        public ?int $repsMax,
        public ?int $durationSec,
        public ?int $restSec,
        public ?string $intensity,
    ) {}

    /** @return array<string, int|string|null> plan_day_exercises columns */
    public function toColumns(): array
    {
        return [
            'sets' => $this->sets,
            'reps_min' => $this->repsMin,
            'reps_max' => $this->repsMax,
            'duration_sec' => $this->durationSec,
            'rest_sec' => $this->restSec,
            'intensity' => $this->intensity,
        ];
    }
}
