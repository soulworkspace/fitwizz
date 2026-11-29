<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\BodyScanResource\Pages;
use App\Models\BodyScan;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

/** Body-scan progress photos (private) with the Gemini Vision analysis. Read-only for admins. */
class BodyScanResource extends Resource
{
    protected static ?string $model = BodyScan::class;

    protected static ?string $navigationIcon = 'heroicon-o-camera';

    protected static ?string $navigationGroup = 'المدرب الذكي (AI)';

    protected static ?string $navigationLabel = 'سجل تطور الجسم';

    protected static ?string $modelLabel = 'مسح جسم';

    protected static ?string $pluralModelLabel = 'مسوحات الجسم';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user:id,name'))
            ->defaultSort('scanned_at', 'desc')
            ->columns([
                ImageColumn::make('front')->label('')->height(56)->state(fn (BodyScan $r) => $r->imageUrl('front')),
                TextColumn::make('scanned_at')->label('التاريخ')->dateTime('Y-m-d H:i')->sortable(),
                TextColumn::make('user.name')->label('المستخدم')->searchable(),
                TextColumn::make('weight_kg')->label('الوزن')->suffix(' kg')->placeholder('—'),
                TextColumn::make('body_fat_pct_estimate')->label('دهون ≈')->suffix('%')->placeholder('—'),
                TextColumn::make('ai_analysis_json.progress_trend')->label('الاتجاه')->badge()->placeholder('—'),
                TextColumn::make('recommended_calories')->label('kcal مقترح')->placeholder('—'),
                TextColumn::make('status')->label('الحالة')->badge()
                    ->color(fn ($state) => ['analyzed' => 'success', 'failed' => 'danger', 'pending' => 'warning'][$state] ?? 'gray'),
            ])
            ->filters([SelectFilter::make('status')->label('الحالة')->options(['analyzed' => 'analyzed', 'failed' => 'failed', 'pending' => 'pending'])])
            ->actions([Tables\Actions\ViewAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        $img = fn (BodyScan $r) => new HtmlString(collect(BodyScan::VIEWS)
            ->map(fn ($v) => $r->imageUrl($v))->filter()
            ->map(fn ($u) => '<a href="' . e($u) . '" target="_blank"><img src="' . e($u) . '" style="height:260px;border-radius:12px;display:inline-block;margin:4px"></a>')
            ->implode(''));
        $json = fn (BodyScan $r) => new HtmlString('<pre style="white-space:pre-wrap;font-size:12px" dir="ltr">' . e(json_encode($r->ai_analysis_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) . '</pre>');

        return $infolist->schema([
            Section::make('الصور')->schema([TextEntry::make('photos')->hiddenLabel()->state($img)->columnSpanFull()]),
            Section::make('التحليل')->schema([
                TextEntry::make('user.name')->label('المستخدم'),
                TextEntry::make('scanned_at')->label('التاريخ')->dateTime('Y-m-d H:i'),
                TextEntry::make('weight_kg')->label('الوزن (kg)')->placeholder('—'),
                TextEntry::make('body_fat_pct_estimate')->label('نسبة الدهون التقديرية %')->placeholder('—'),
                TextEntry::make('recommended_calories')->label('السعرات المقترحة')->placeholder('—'),
                TextEntry::make('status')->label('الحالة')->badge(),
                TextEntry::make('ai_feedback_text')->label('ملاحظات Gemini')->columnSpanFull()->placeholder('—'),
            ])->columns(3),
            Section::make('JSON الكامل')->collapsed()->schema([TextEntry::make('analysis_json')->hiddenLabel()->state($json)->columnSpanFull()]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBodyScans::route('/'),
            'view' => Pages\ViewBodyScan::route('/{record}'),
        ];
    }
}
