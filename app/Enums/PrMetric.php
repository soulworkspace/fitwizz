<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum PrMetric: string
{
    use HasLabel;

    case MaxWeight = 'max_weight';
    case MaxReps = 'max_reps';
    case EstimatedOneRepMax = 'est_one_rep_max';
    case LongestDuration = 'longest_duration';
}
