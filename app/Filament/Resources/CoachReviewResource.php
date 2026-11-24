<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\CoachReviewResource\Pages;
use App\Models\CoachReview;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/** Moderation of member → coach reviews (hide abusive ones; stats recalculate automatically). */
class CoachReviewResource extends Resource
{
    protected static ?string $model = CoachReview::class;

    protected static ?string $navigationIcon = 'heroicon-o-star';

    protected static ?string $navigationGroup = 'المدرّبون';

    protected static ?string $navigationLabel = 'تقييمات المدرّبين';

    protected static ?string $modelLabel = 'تقييم';

    protected static ?string $pluralModelLabel = 'التقييمات';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Select::make('coach_id')->label('المدرّب')->relationship('coach', 'name')->disabled()->dehydrated(false),
            Select::make('member_id')->label('المتدرّب')->relationship('member', 'name')->disabled()->dehydrated(false),
            Select::make('rating')->label('التقييم')->options([1 => '★', 2 => '★★', 3 => '★★★', 4 => '★★★★', 5 => '★★★★★'])->required(),
            Toggle::make('is_visible')->label('ظاهر للعموم'),
            Textarea::make('comment')->label('التعليق')->rows(4)->maxLength(1000)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('coach.name')->label('المدرّب')->searchable()->sortable(),
                TextColumn::make('member.name')->label('المتدرّب')->searchable(),
                TextColumn::make('rating')->label('التقييم')->sortable()
                    ->formatStateUsing(fn ($state) => str_repeat('★', (int) $state))
                    ->color(fn ($state) => $state >= 4 ? 'success' : ($state <= 2 ? 'danger' : 'warning')),
                TextColumn::make('comment')->label('التعليق')->limit(60)->tooltip(fn (CoachReview $r) => $r->comment)->wrap(),
                ToggleColumn::make('is_visible')->label('ظاهر'),
                TextColumn::make('created_at')->label('التاريخ')->date('Y-m-d')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('coach_id')->label('المدرّب')
                    ->options(fn () => User::query()->eligibleCoaches()->orderBy('name')->pluck('name', 'id'))->searchable(),
                SelectFilter::make('rating')->label('التقييم')->options([1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5']),
                TernaryFilter::make('is_visible')->label('ظاهر'),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()])]);
    }

    public static function canCreate(): bool
    {
        return false; // reviews are written by linked members only
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCoachReviews::route('/'),
            'edit' => Pages\EditCoachReview::route('/{record}/edit'),
        ];
    }
}
