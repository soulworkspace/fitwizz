<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\Equipment;
use App\Enums\ExperienceLevel;
use App\Enums\MovementPattern;
use App\Filament\Resources\ExerciseResource\Pages;
use App\Models\Exercise;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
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
                Select::make('difficulty')->label('مستوى الصعوبة')->required()->default(2)
                    ->options([1 => '★ سهل جداً', 2 => '★★ سهل', 3 => '★★★ متوسط', 4 => '★★★★ صعب', 5 => '★★★★★ صعب جداً']),
            ])->columns(3),

            Section::make('الوسائط المرئية')
                ->description('ارفع فيديو تعريفياً أو ضع رابط YouTube / Vimeo. الملف المرفوع له الأولوية على الرابط.')
                ->icon('heroicon-o-film')
                ->schema([
                    TextInput::make('video_url')->label('رابط الفيديو (YouTube / Vimeo / mp4)')->url()->maxLength(500)
                        ->prefixIcon('heroicon-o-link')->live(onBlur: true)->columnSpanFull(),
                    FileUpload::make('video_path')->label('أو ارفع ملف فيديو')
                        ->disk('public')->directory('exercises/videos')->visibility('public')
                        ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/quicktime'])
                        ->maxSize(102400) // KB (100 MB) — also raise upload_max_filesize / post_max_size in php.ini
                        ->downloadable()->openable()->live(),
                    FileUpload::make('muscle_image')->label('صورة العضلة المستهدفة')
                        ->disk('public')->directory('exercises/muscles')->visibility('public')
                        ->image()->imageEditor()->imagePreviewHeight('220')
                        ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'])
                        ->maxSize(4096),
                    Placeholder::make('video_preview')->label('معاينة الفيديو')->columnSpanFull()
                        ->visible(fn (Get $get): bool => filled($get('video_url')) && blank($get('video_path')))
                        ->content(function (Get $get): HtmlString {
                            $probe = new Exercise(['video_url' => $get('video_url')]);
                            if ($embed = $probe->videoEmbedUrl()) {
                                return new HtmlString('<div style="aspect-ratio:16/9;max-width:560px"><iframe src="' . e($embed) . '" style="width:100%;height:100%;border:0;border-radius:12px" allowfullscreen loading="lazy"></iframe></div>');
                            }
                            if ($file = $probe->videoFileUrl()) {
                                return new HtmlString('<video src="' . e($file) . '" controls preload="metadata" style="max-width:560px;border-radius:12px"></video>');
                            }

                            return new HtmlString('<span style="color:#b45309">رابط غير مدعوم للمعاينة — استخدم YouTube أو Vimeo أو ملف mp4.</span>');
                        }),
                    TextInput::make('media_url')->label('صورة/وسائط قديمة (اختياري)')->url()->maxLength(255)->columnSpanFull(),
                ])->columns(2),

            Section::make('الشرح والأخطاء الشائعة')->schema([
                Tabs::make('instructions')->tabs([
                    Tabs\Tab::make('العربية')->schema([
                        Textarea::make('instructions_ar')->label('طريقة الأداء خطوة بخطوة')->rows(6)->maxLength(5000)
                            ->extraInputAttributes(['dir' => 'rtl']),
                        Textarea::make('common_mistakes_ar')->label('الأخطاء الشائعة')->rows(4)->maxLength(3000)
                            ->helperText('سطر لكل خطأ')->extraInputAttributes(['dir' => 'rtl']),
                        TagsInput::make('cues.ar')->label('إرشادات سريعة'),
                    ]),
                    Tabs\Tab::make('English')->schema([
                        Textarea::make('instructions_en')->label('How to perform (step by step)')->rows(6)->maxLength(5000)
                            ->extraInputAttributes(['dir' => 'ltr']),
                        Textarea::make('common_mistakes_en')->label('Common mistakes')->rows(4)->maxLength(3000)
                            ->helperText('One mistake per line')->extraInputAttributes(['dir' => 'ltr']),
                        TagsInput::make('cues.en')->label('Quick cues'),
                    ]),
                ])->columnSpanFull(),
            ]),

            Section::make('العضلات والمعدّات والسلامة')->schema([
                TagsInput::make('primary_muscles')->label('العضلات الأساسية')->required(),
                TagsInput::make('secondary_muscles')->label('العضلات الثانوية'),
                CheckboxList::make('equipment')->label('المعدّات المطلوبة (فارغ = وزن الجسم)')
                    ->options(Equipment::options())->columns(3),
                CheckboxList::make('contraindications')->label('لا يُقترح مع')->options($tags)->columns(3),
                Toggle::make('is_low_impact')->label('منخفض التأثير')->default(true),
                Toggle::make('is_compound')->label('تمرين مركّب')->default(true),
                Toggle::make('is_active')->label('مفعّل')->default(true),
            ])->columns(2)->collapsible(),

            Section::make('الجرعة الافتراضية')->schema([
                TextInput::make('default_sets')->label('المجموعات')->numeric()->minValue(1)->maxValue(10)->default(3)->required(),
                TextInput::make('reps_min')->label('تكرارات (أدنى)')->numeric()->minValue(1)->maxValue(100),
                TextInput::make('reps_max')->label('تكرارات (أقصى)')->numeric()->minValue(1)->maxValue(100)->gte('reps_min'),
                TextInput::make('duration_sec')->label('المدة (ث)')->numeric()->minValue(5)->maxValue(7200),
                TextInput::make('rest_sec')->label('الراحة (ث)')->numeric()->minValue(0)->maxValue(600)->default(60)->required(),
            ])->columns(5)->collapsible(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('muscle_image')->label('العضلة')->disk('public')->square()->size(44),
                TextColumn::make('name_en')->label('EN')->searchable()->sortable(),
                TextColumn::make('name_ar')->label('AR')->searchable(),
                TextColumn::make('pattern')->label('النمط')->badge()->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('level')->label('المستوى')->badge()->formatStateUsing(fn ($state) => $state?->label()),
                TextColumn::make('difficulty')->label('الصعوبة')->sortable()
                    ->formatStateUsing(fn ($state) => str_repeat('★', (int) $state)),
                IconColumn::make('has_video')->label('فيديو')->boolean()
                    ->state(fn (Exercise $record): bool => $record->hasVideo()),
                IconColumn::make('has_instructions')->label('شرح')->boolean()
                    ->state(fn (Exercise $record): bool => filled($record->instructions_ar) || filled($record->instructions_en)),
                Tables\Columns\ToggleColumn::make('is_active')->label('مفعّل'),
            ])
            ->defaultSort('pattern')
            ->filters([
                SelectFilter::make('pattern')->label('النمط')->options(MovementPattern::options()),
                SelectFilter::make('level')->label('المستوى')->options(ExperienceLevel::options()),
                SelectFilter::make('difficulty')->label('الصعوبة')->options(array_combine(Exercise::DIFFICULTIES, Exercise::DIFFICULTIES)),
                TernaryFilter::make('has_video')->label('له فيديو')
                    ->queries(
                        true: fn (Builder $query) => $query->where(fn ($w) => $w->whereNotNull('video_path')->orWhereNotNull('video_url')),
                        false: fn (Builder $query) => $query->whereNull('video_path')->whereNull('video_url'),
                    ),
                TernaryFilter::make('is_active')->label('مفعّل'),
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
