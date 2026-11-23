<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum GoalType: string
{
    use HasLabel;

    case FatLoss = 'fat_loss';
    case MuscleGain = 'muscle_gain';
    case GeneralFitness = 'general_fitness';
    case Strength = 'strength';
    case Endurance = 'endurance';
    case Maintenance = 'maintenance';
}
