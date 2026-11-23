<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum TrainingLocation: string
{
    use HasLabel;

    case Home = 'home';
    case Gym = 'gym';
    case Outdoor = 'outdoor';
}
