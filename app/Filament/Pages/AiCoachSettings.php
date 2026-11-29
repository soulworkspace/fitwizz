<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Services\Ai\GeminiMultimodalCoachService;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/** Admin-editable persona / system prompt and free-tier quota of the multimodal AI coach. */
class AiCoachSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cpu-chip';

    protected static ?string $navigationGroup = 'المدرب الذكي (AI)';

    protected static ?string $navigationLabel = 'إعدادات المدرب الذكي';

    protected static ?string $title = 'إعدادات المدرب الذكي (Gemini)';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.ai-coach-settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'system_prompt' => Setting::get(GeminiMultimodalCoachService::SETTING_PROMPT) ?: GeminiMultimodalCoachService::DEFAULT_PERSONA,
            'free_limit' => (int) Setting::get(GeminiMultimodalCoachService::SETTING_FREE_LIMIT, config('fitwizz.tiers.free.ai_coach_daily_limit', 5)),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            Section::make('شخصية المدرب الذكي (System Prompt)')
                ->description('يُضاف هذا النص في بداية كل طلب إلى Gemini (الأوامر الصوتية، تحليل الوجبات، مسح الجسم). قواعد السلامة وصيغة JSON تُضاف تلقائياً ولا يمكن حذفها من هنا.')
                ->schema([
                    Textarea::make('system_prompt')->label('التوجيهات')->rows(10)->required()->maxLength(6000)
                        ->extraInputAttributes(['dir' => 'auto', 'style' => 'font-family: ui-monospace, monospace; font-size: 13px']),
                ]),
            Section::make('الحصص')->schema([
                TextInput::make('free_limit')->label('عدد الأوامر/التحليلات اليومية للباقة المجانية')->numeric()->minValue(0)->maxValue(100)->required()
                    ->helperText('مشتركو Pro بلا حدود. مسح الجسم: مرة كل 30 يوماً للمجاني و3 يومياً لـ Pro.'),
            ]),
            Section::make('حالة الاتصال')->schema([
                Placeholder::make('status')->label('Gemini')
                    ->content(fn () => filled(config('services.gemini.key'))
                        ? '✅ المفتاح موجود — النموذج: ' . config('services.gemini.model')
                        : '⚠️ GEMINI_API_KEY غير مضبوط في ملف .env'),
            ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        Setting::set(GeminiMultimodalCoachService::SETTING_PROMPT, trim((string) $data['system_prompt']), 'ai', 'textarea', 'AI coach persona / system prompt');
        Setting::set(GeminiMultimodalCoachService::SETTING_FREE_LIMIT, (string) (int) $data['free_limit'], 'ai', 'number', 'Free daily AI coach interactions');
        Notification::make()->title('تم الحفظ')->success()->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reset')->label('استعادة النص الافتراضي')->color('gray')->requiresConfirmation()
                ->action(function (): void {
                    $this->data['system_prompt'] = GeminiMultimodalCoachService::DEFAULT_PERSONA;
                }),
        ];
    }
}
