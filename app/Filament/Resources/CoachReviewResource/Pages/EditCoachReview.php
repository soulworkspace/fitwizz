<?php

declare(strict_types=1);

namespace App\Filament\Resources\CoachReviewResource\Pages;

use App\Filament\Resources\CoachReviewResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCoachReview extends EditRecord
{
    protected static string $resource = CoachReviewResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
