<?php

declare(strict_types=1);

namespace App\Filament\Resources\SafetyScreeningResource\Pages;

use App\Filament\Resources\SafetyScreeningResource;
use Filament\Resources\Pages\ListRecords;

class ListSafetyScreenings extends ListRecords
{
    protected static string $resource = SafetyScreeningResource::class;
}
