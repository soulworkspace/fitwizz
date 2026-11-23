<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Actions\Safety\RecordClinicianClearance;
use App\Enums\RiskLevel;
use App\Filament\Resources\SafetyScreeningResource\Pages;
use App\Models\SafetyScreening;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

/** Review queue for safety screenings; the only place clinician clearance is recorded. */
class SafetyScreeningResource extends Resource
{
    protected static ?string $model = SafetyScreening::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'السلامة';

    protected static ?string $navigationLabel = 'فحوصات السلامة';

    protected static ?string $modelLabel = 'فحص سلامة';

    protected static ?string $pluralModelLabel = 'فحوصات السلامة';

    public static function getNavigationBadge(): ?string
    {
        $count = SafetyScreening::query()->where('referral_required', true)->whereNull('clinician_cleared_at')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user:id,name,phone', 'clearedBy:id,name']))
            ->defaultSort('screened_at', 'desc')
            ->columns([
                TextColumn::make('user.name')->label('العضو')->searchable(),
                TextColumn::make('user.phone')->label('الهاتف')->toggleable(),
                TextColumn::make('risk_level')->label('المستوى')->badge()
                    ->formatStateUsing(fn (?RiskLevel $state) => $state?->label())
                    ->color(fn (?RiskLevel $state) => match ($state) {
                        RiskLevel::Referral => 'danger',
                        RiskLevel::Caution => 'warning',
                        default => 'success',
                    }),
                // getStateUsing (not formatStateUsing): array state would otherwise be formatted per item.
                TextColumn::make('flags_summary')->label('المؤشرات')->wrap()
                    ->getStateUsing(fn (SafetyScreening $record): string => collect($record->flags)
                        ->map(fn (string $f) => __('safety.flags.' . $f))->implode('، ') ?: '—'),
                IconColumn::make('is_minor')->label('قاصر')->boolean(),
                TextColumn::make('screened_at')->label('تاريخ الفحص')->dateTime('Y-m-d')->sortable(),
                TextColumn::make('expires_at')->label('صالح حتى')->date('Y-m-d'),
                TextColumn::make('clinician_cleared_at')->label('الموافقة الطبية')->dateTime('Y-m-d')
                    ->description(fn (SafetyScreening $r) => $r->clearedBy?->name)->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('risk_level')->label('المستوى')->options(RiskLevel::options()),
                Filter::make('awaiting_clearance')->label('إحالات بانتظار الموافقة')
                    ->query(fn (Builder $query) => $query->where('referral_required', true)->whereNull('clinician_cleared_at'))
                    ->default(),
            ])
            ->actions([
                Tables\Actions\Action::make('clear')
                    ->label('تسجيل موافقة طبية')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (SafetyScreening $r): bool => $r->referral_required && ! $r->isClinicianCleared())
                    ->requiresConfirmation()
                    ->modalDescription('أكّد أن مختصاً صحياً وافق على ممارسة التمرين. ستُبنى للعضو خطة محافظة فقط.')
                    ->action(function (SafetyScreening $record, RecordClinicianClearance $clearance): void {
                        try {
                            $clearance->execute(auth()->user(), $record);
                            Notification::make()->title('تم تسجيل الموافقة')->success()->send();
                        } catch (AuthorizationException) {
                            Notification::make()->title('غير مسموح')->body('لا يمكنك اعتماد هذا الفحص.')->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListSafetyScreenings::route('/')];
    }
}
