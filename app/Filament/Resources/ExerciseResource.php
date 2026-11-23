<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\Equipment;
use App\Enums\ExperienceLevel;
use App\Enums\MovementPattern;
use App\Filament\Resources\ExerciseResource\Pages;
use App\Models\Exercise;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ExerciseResource extends Resource
{
    protected static ?string $model = Exercise::class;

    protected static ?string $navigationIcon = 'heroicon-o-bolt';

    protected static ?string $navigationGroup = 'المحتوى الرياضي';

    protected static ?string $navigationLabel = 'مكتبة التمارين';

    protected static ?string $modelLabel = 'تمرين';

    protected static ?string $pluralModelLabel = 'التمارين';

    protected static ?string $recordTitleAttribute = 'name_en';

    public static function form(Form $form): Form
    {
        $tags = collect(Exercise::TAGS)->mapWithKeys(fn (string $t) => [$t => __('app.tags.' . $t)])->all();

        return $form->schema([
            Section::make('الهوية')->schema([
                TextInput::make('name_en')->label('الاسم (EN)')->required()->maxLength(120)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set, ?Exercise $record) => $record ?? $set('slug', Str::slug((string) $state))),
                TextInput::make('name_ar')->label('الاسم (AR)')->maxLength(120),
                TextInput::make('slug')->required()->maxLength(80)->unique(ignoreRecord: true)->alphaDash(),
                Select::make('pattern')->label('نمط الحركة')->options(MovementPattern::options())->required(),
                Select::make('level')->label('المستوى')->options(ExperienceLevel::options())->required(),
                TextInput::make('media_url')->label('رابط الوسائط (فيديو/صورة)')->url()->maxLength(255),
            ])->columns(3),

            Section::make('العضلات والمعدّات والسلامة')->schema([
                TagsInput::make('primary_muscles')->label('العضلات الأساسية')->required(),
                TagsInput::make('secondary_muscles')->label('العضلات الثانوية'),
                CheckboxList::make('equipment')->label('المعدّات المطلوبة (فارغ = وزن الجسم)')
                    ->options(Equipment::options())->columns(3),
                CheckboxList::make('contraindications')->label('لا يُقترح مع')->options($tags)->columns(3),
                Toggle::make('is_low_impact')->label('منخفض التأثير')->default(true),
                Toggle::make('is_compound')->label('تمرين مركّب')->default(true),
                Toggle::make('is_active')->label('مفعّل')->default(true),
            ])->columns(2),

            Section::make('الجرعة الافتراضية والإرشادات')->schema([
                TextInput::make('default_sets')->label('المجموعات')->numeric()->minValue(1)->maxValue(10)->default(3)->required(),
                TextInput::make('reps_min')->label('تكرارات (أدنى)')->numeric()->minValue(1)->maxValue(100),
                TextInput::make('reps_max')->label('تكرارات (أقصى)')->numeric()->minValue(1)->maxValue(100)->gte('reps_min'),
                TextInput::make('duration_sec')->label('المدة (ث)')->numeric()->minValue(5)->maxValue(7200),
                TextInput::make('rest_sec')->label('الراحة (ث)')->numeric()->minValue(0)->maxValue(600)->default(60)->required(),
                TagsInput::make('cues.en')->label('Cues (EN)')->columnSpanFull(),
                TagsInput::make('cues.ar')->label('إرشادات (AR)')->columnSpanFull(),
            ])->columns(5),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name_en')->label('EN')->searchable()->sortable(),
                TextColumn::make('name_ar')->label('AR')->searchable(),
                TextColumn::make('pattern')->label('النمط')->badge()->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('level')->label('المستوى')->badge()->formatStateUsing(fn ($state) => $state?->label()),
                IconColumn::make('is_low_impact')->label('منخفض التأثير')->boolean(),
                Tables\Columns\ToggleColumn::make('is_active')->label('مفعّل'),
            ])
            ->defaultSort('pattern')
            ->filters([
                SelectFilter::make('pattern')->label('النمط')->options(MovementPattern::options()),
                SelectFilter::make('level')->label('المستوى')->options(ExperienceLevel::options()),
                Tables\Filters\TernaryFilter::make('is_active')->label('مفعّل'),
            ])
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExercises::route('/'),
            'create' => Pages\CreateExercise::route('/create'),
            'edit' => Pages\EditExercise::route('/{record}/edit'),
        ];
    }
}
