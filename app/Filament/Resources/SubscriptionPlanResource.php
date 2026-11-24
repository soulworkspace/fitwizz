<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\PlanTier;
use App\Filament\Resources\SubscriptionPlanResource\Pages;
use App\Models\SubscriptionPlan;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class SubscriptionPlanResource extends Resource
{
    protected static ?string $model = SubscriptionPlan::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'الاشتراكات والمدفوعات';

    protected static ?string $navigationLabel = 'الباقات والأسعار';

    protected static ?string $modelLabel = 'باقة';

    protected static ?string $pluralModelLabel = 'الباقات';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Section::make()->schema([
                TextInput::make('name_ar')->label('الاسم (AR)')->required()->maxLength(80),
                TextInput::make('name_en')->label('الاسم (EN)')->required()->maxLength(80),
                TextInput::make('slug')->required()->maxLength(40)->alphaDash()->unique(ignoreRecord: true),
                Select::make('tier')->label('المستوى الممنوح')->required()
                    ->options([PlanTier::Premium->value => 'Pro (Premium)', PlanTier::Coach->value => 'Coach / Gym']),
                TextInput::make('price_dzd')->label('السعر (د.ج)')->numeric()->minValue(50)->required()->suffix('DZD'),
                TextInput::make('price_usd')->label('السعر بالدولار (Stripe)')->numeric()->minValue(0.5)->suffix('USD'),
                TextInput::make('duration_days')->label('المدة (أيام)')->numeric()->minValue(1)->maxValue(1095)->required()->default(30),
                TextInput::make('sort')->label('الترتيب')->numeric()->default(0),
                Toggle::make('is_featured')->label('مُميّزة (الأفضل قيمة)'),
                Toggle::make('is_active')->label('مفعّلة')->default(true),
            ])->columns(2),
            Section::make('مزايا إضافية تظهر في البطاقة (اختياري)')->schema([
                TagsInput::make('highlights.ar')->label('بالعربية'),
                TagsInput::make('highlights.en')->label('English'),
            ])->columns(2)->collapsible(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name_ar')->label('الباقة')->description(fn (SubscriptionPlan $p) => $p->name_en),
                TextColumn::make('price_dzd')->label('السعر')->formatStateUsing(fn ($state) => number_format((int) $state, 0, ',', ' ') . ' DZD'),
                TextColumn::make('price_usd')->label('USD')->placeholder('—'),
                TextColumn::make('duration_days')->label('المدة')->suffix(' يوم'),
                TextColumn::make('subscriptions_count')->label('المشتركون')->counts('subscriptions'),
                ToggleColumn::make('is_featured')->label('مميّزة'),
                ToggleColumn::make('is_active')->label('مفعّلة'),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSubscriptionPlans::route('/'),
            'create' => Pages\CreateSubscriptionPlan::route('/create'),
            'edit' => Pages\EditSubscriptionPlan::route('/{record}/edit'),
        ];
    }
}
