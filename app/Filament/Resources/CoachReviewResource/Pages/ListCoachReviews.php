<?php

declare(strict_types=1);

namespace App\Filament\Resources\CoachReviewResource\Pages;

use App\Filament\Resources\CoachReviewResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCoachReviews extends ListRecords
{
    protected static string $resource = CoachReviewResource::class;

}
