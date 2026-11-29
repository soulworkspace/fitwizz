<?php

declare(strict_types=1);

namespace App\Filament\Resources\AiVoiceLogResource\Pages;

use App\Filament\Resources\AiVoiceLogResource;
use Filament\Resources\Pages\ListRecords;

class ListAiVoiceLogs extends ListRecords
{
    protected static string $resource = AiVoiceLogResource::class;
}
