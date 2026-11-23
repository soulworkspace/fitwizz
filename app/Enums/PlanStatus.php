<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum PlanStatus: string
{
    use HasLabel;

    case Draft = 'draft';
    case Active = 'active';
    case Suspended = 'suspended'; // safety re-screen flagged referral
    case Archived = 'archived';
}
