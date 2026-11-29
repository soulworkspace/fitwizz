<?php

declare(strict_types=1);

namespace App\Filament\Resources\MealLogResource\Pages;

use App\Filament\Resources\MealLogResource;
use Filament\Resources\Pages\EditRecord;

class EditMealLog extends EditRecord
{
    protected static string $resource = MealLogResource::class;
}
