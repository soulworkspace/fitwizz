<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum SessionPhase: string
{
    use HasLabel;

    case Warmup = 'warmup';
    case Main = 'main';
    case Cardio = 'cardio';
    case Cooldown = 'cooldown';
}
