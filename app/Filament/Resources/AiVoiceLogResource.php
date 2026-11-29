<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\AiVoiceLogResource\Pages;
use App\Models\AiVoiceLog;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

/** Audit trail of every AI coach interaction (voice, typed, meal analysis, body scan). Read-only. */
class AiVoiceLogResource extends Resource
{
    protected static ?string $model = AiVoiceLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-microphone';

    protected static ?string $navigationGroup = 'المدرب الذكي (AI)';

    protected static ?string $navigationLabel = 'سجل التفاعلات الصوتية';

    protected static ?string $modelLabel = 'تفاعل';

    protected static ?string $pluralModelLabel = 'التفاعلات';

    protected static ?int $navigationSort = 1;

    private const TYPES = ['voice' => 'صوت', 'text' => 'نص', 'meal_photo' => 'صورة وجبة', 'meal_text' => 'وصف وجبة', 'body_scan' => 'مسح الجسم'];

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user:id,name'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('الوقت')->dateTime('Y-m-d H:i')->sortable(),
                TextColumn::make('user.name')->label('المستخدم')->searchable(),
                TextColumn::make('input_type')->label('النوع')->badge()->formatStateUsing(fn ($state) => self::TYPES[$state] ?? $state),
                TextColumn::make('transcript')->label('النص المفرّغ')->limit(60)->wrap()->searchable()->placeholder('—'),
                TextColumn::make('actions')->label('الإجراءات')->badge()
                    ->state(fn (AiVoiceLog $r) => collect($r->actions ?? [])->pluck('type')->filter()->unique()->values()->all()),
                TextColumn::make('status')->label('الحالة')->badge()
                    ->color(fn ($state) => ['ok' => 'success', 'failed' => 'danger', 'limited' => 'warning'][$state] ?? 'gray'),
                TextColumn::make('latency_ms')->label('ms')->numeric()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('tokens')->label('Tokens')->numeric()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('input_type')->label('النوع')->options(self::TYPES),
                SelectFilter::make('status')->label('الحالة')->options(['ok' => 'ok', 'failed' => 'failed', 'limited' => 'limited']),
            ])
            ->actions([Tables\Actions\ViewAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make('التفاعل')->schema([
                TextEntry::make('user.name')->label('المستخدم'),
                TextEntry::make('input_type')->label('النوع')->formatStateUsing(fn ($state) => self::TYPES[$state] ?? $state),
                TextEntry::make('created_at')->label('الوقت')->dateTime('Y-m-d H:i:s'),
                TextEntry::make('status')->label('الحالة')->badge(),
                TextEntry::make('model')->label('النموذج')->placeholder('—'),
                TextEntry::make('latency_ms')->label('زمن الاستجابة (ms)')->placeholder('—'),
                TextEntry::make('audio_path')->label('التسجيل الصوتي')->columnSpanFull()
                    ->visible(fn (AiVoiceLog $r) => filled($r->audio_path))
                    ->formatStateUsing(fn (AiVoiceLog $r) => new HtmlString('<audio controls preload="none" style="width:100%" src="' . e((string) $r->audioUrl()) . '"></audio>')),
                TextEntry::make('transcript')->label('النص المفرّغ')->columnSpanFull()->placeholder('—'),
                TextEntry::make('translation')->label('الترجمة')->columnSpanFull()->placeholder('—'),
                TextEntry::make('reply_text')->label('رد المدرب الذكي')->columnSpanFull()->placeholder('—'),
                TextEntry::make('error')->label('الخطأ')->columnSpanFull()->placeholder('—')->color('danger'),
            ])->columns(3),
            Section::make('البيانات المهيكلة (JSON)')->collapsed()->schema([
                TextEntry::make('actions_json')->label('ما استخرجه Gemini')->columnSpanFull()
                    ->state(fn (AiVoiceLog $r) => new HtmlString('<pre style="white-space:pre-wrap;font-size:12px" dir="ltr">' . e(json_encode($r->actions, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) . '</pre>')),
                TextEntry::make('results_json')->label('ما تم حفظه')->columnSpanFull()
                    ->state(fn (AiVoiceLog $r) => new HtmlString('<pre style="white-space:pre-wrap;font-size:12px" dir="ltr">' . e(json_encode($r->results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) . '</pre>')),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAiVoiceLogs::route('/'),
            'view' => Pages\ViewAiVoiceLog::route('/{record}'),
        ];
    }
}
