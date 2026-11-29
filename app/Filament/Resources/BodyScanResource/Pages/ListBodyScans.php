<?php

declare(strict_types=1);

namespace App\Filament\Resources\BodyScanResource\Pages;

use App\Filament\Resources\BodyScanResource;
use Filament\Resources\Pages\ListRecords;

class ListBodyScans extends ListRecords
{
    protected static string $resource = BodyScanResource::class;
}
