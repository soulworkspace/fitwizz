<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum PlanSplit: string
{
    use HasLabel;

    case FullBody = 'full_body';
    case UpperLower = 'upper_lower';
    case PushPullLegs = 'push_pull_legs';
    case Hybrid = 'hybrid';             // upper/lower + core & conditioning day
    case Conditioning = 'conditioning'; // endurance-led
}
