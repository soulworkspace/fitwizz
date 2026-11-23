<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum PlanTier: string
{
    use HasLabel;

    case Free = 'free';
    case Premium = 'premium';
    case Coach = 'coach';
}
