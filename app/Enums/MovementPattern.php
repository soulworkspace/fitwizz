<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum MovementPattern: string
{
    use HasLabel;

    case Squat = 'squat';
    case Hinge = 'hinge';
    case Lunge = 'lunge';
    case HorizontalPush = 'horizontal_push';
    case VerticalPush = 'vertical_push';
    case HorizontalPull = 'horizontal_pull';
    case VerticalPull = 'vertical_pull';
    case CoreAntiExtension = 'core_anti_extension';
    case CoreRotation = 'core_rotation';
    case Carry = 'carry';
    case Mobility = 'mobility';   // dynamic, warm-up
    case Stretch = 'stretch';     // static, cool-down
    case Cardio = 'cardio';       // steady state
    case Intervals = 'intervals';

    public function isCardio(): bool
    {
        return $this === self::Cardio || $this === self::Intervals;
    }
}
