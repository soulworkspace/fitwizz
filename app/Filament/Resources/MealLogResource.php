<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\MealLogResource\Pages;
use App\Models\MealLog;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class MealLogResource extends Resource
{
    protected static ?string $model = MealLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-cake';

    protected static ?string $navigationGroup = 'المدرب الذكي (AI)';

    protected static ?string $navigationLabel = 'سجل الوجبات';

    protected static ?string $modelLabel = 'وجبة';

    protected static ?string $pluralModelLabel = 'الوجبات';

    protected static ?int $navigationSort = 2;

    private const TYPES = ['breakfast' => 'فطور', 'lunch' => 'غداء', 'dinner' => 'عشاء', 'snack' => 'وجبة خفيفة'];

    private const SOURCES = ['voice' => 'صوت', 'photo' => 'صورة', 'text' => 'نص', 'manual' => 'يدوي'];

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Placeholder::make('photo')->label('صورة الطبق')->columnSpanFull()
                ->visible(fn (?MealLog $record) => filled($record?->meal_image_path))
                ->content(fn (MealLog $record) => new HtmlString('<img src="' . e((string) $record->imageUrl()) . '" style="max-height:260px;border-radius:12px">')),
            Select::make('meal_type')->label('الوجبة')->options(self::TYPES)->required(),
            DateTimePicker::make('logged_at')->label('الوقت')->required(),
            Textarea::make('description')->label('الوصف')->required()->maxLength(1000)->columnSpanFull(),
            TextInput::make('calories')->label('السعرات')->numeric()->minValue(0)->maxValue(5000)->required(),
            TextInput::make('protein_g')->label('بروتين (غ)')->numeric()->minValue(0)->maxValue(400),
            TextInput::make('carbs_g')->label('كربوهيدرات (غ)')->numeric()->minValue(0)->maxValue(800),
            TextInput::make('fats_g')->label('دهون (غ)')->numeric()->minValue(0)->maxValue(400),
            Textarea::make('ai_advice')->label('نصيحة الذكاء الاصطناعي')->maxLength(1000)->columnSpanFull(),
        ])->columns(4);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user:id,name'))
            ->defaultSort('logged_at', 'desc')
            ->columns([
                ImageColumn::make('thumb')->label('')->square()->size(44)
                    ->state(fn (MealLog $r) => $r->imageUrl()),
                TextColumn::make('logged_at')->label('الوقت')->dateTime('Y-m-d H:i')->sortable(),
                TextColumn::make('user.name')->label('المستخدم')->searchable(),
                TextColumn::make('meal_type')->label('الوجبة')->badge()->formatStateUsing(fn ($state) => self::TYPES[$state] ?? $state),
                TextColumn::make('description')->label('الوصف')->limit(50)->wrap()->searchable(),
                TextColumn::make('calories')->label('kcal')->sortable(),
                TextColumn::make('protein_g')->label('P')->suffix(' g'),
                TextColumn::make('carbs_g')->label('C')->suffix(' g')->toggleable(),
                TextColumn::make('fats_g')->label('F')->suffix(' g')->toggleable(),
                TextColumn::make('source')->label('المصدر')->badge()->formatStateUsing(fn ($state) => self::SOURCES[$state] ?? $state),
            ])
            ->filters([
                SelectFilter::make('meal_type')->label('الوجبة')->options(self::TYPES),
                SelectFilter::make('source')->label('المصدر')->options(self::SOURCES),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMealLogs::route('/'),
            'edit' => Pages\EditMealLog::route('/{record}/edit'),
        ];
    }
}
