<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ReminderType: string
{
    use HasLabel;

    case Water = 'water';
    case Meal = 'meal';
    case Movement = 'movement';
    case Sleep = 'sleep';
    case Workout = 'workout';
}
