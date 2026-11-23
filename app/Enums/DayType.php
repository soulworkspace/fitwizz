<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum DayType: string
{
    use HasLabel;

    case Strength = 'strength';
    case Cardio = 'cardio';
    case Recovery = 'recovery'; // light mobility
    case Rest = 'rest';
}
