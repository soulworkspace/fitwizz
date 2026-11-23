<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum Equipment: string
{
    use HasLabel;

    case Dumbbell = 'dumbbell';
    case Barbell = 'barbell';
    case Kettlebell = 'kettlebell';
    case Band = 'band';
    case Bench = 'bench';
    case PullupBar = 'pullup_bar';
    case Machine = 'machine';
    case Cable = 'cable';
    case Bike = 'bike';
    case Treadmill = 'treadmill';

    /** Standard commercial-gym inventory. @return list<self> */
    public static function gym(): array
    {
        return self::cases();
    }
}
