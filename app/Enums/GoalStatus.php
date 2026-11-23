<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum GoalStatus: string
{
    use HasLabel;

    case Active = 'active';
    case Paused = 'paused';
    case Achieved = 'achieved';
    case Abandoned = 'abandoned';
}
