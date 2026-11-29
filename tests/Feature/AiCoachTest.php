<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Pages\AiCoachSettings;
use App\Livewire\Body\ScanCamera;
use App\Livewire\Nutrition\Tracker as NutritionTracker;
use App\Livewire\Voice\GlobalVoiceCoach;
use App\Models\AiVoiceLog;
use App\Models\BodyScan;
use App\Models\MealLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\Ai\GeminiMultimodalCoachService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Multimodal AI coach end-to-end with a faked Gemini API (voice → actions → DB, meals, body scans, admin). */
final class AiCoachTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    /** @var array<string, mixed> next voice response */
    private array $voice = [];

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'fitwizz.demo.enabled' => true,
            'fitwizz.demo.password' => 'password123',
            'fitwizz.super_admin' => ['name' => 'Admin', 'email' => 'admin@laghouatcycle.com', 'phone' => '0550112233', 'password' => 'StrongSecurePassword2026!'],
            'services.gemini.key' => 'test-key',
        ]);
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->fakeGemini();
    }

    private function fakeGemini(): void
    {
        Http::fake(function (Request $request) {
            $props = $request->data()['generationConfig']['responseSchema']['properties'] ?? [];
            $json = match (true) {
                isset($props['actions']) => $this->voice,
                isset($props['is_food']) => [
                    'is_food' => true, 'meal_type' => 'lunch', 'description' => 'كسكسي بالدجاج والخضر',
                    'items' => [['name' => 'Couscous', 'quantity' => '250 g', 'calories' => 420], ['name' => 'Chicken', 'quantity' => '150 g', 'calories' => 250]],
                    'calories' => 720, 'protein_g' => 42, 'carbs_g' => 95, 'fats_g' => 18, 'confidence' => 'medium',
                    'advice' => 'وجبة متوازنة، أضف كوب لبن لرفع البروتين.',
                ],
                isset($props['usable']) => [
                    'usable' => true, 'quality_issues' => [], 'body_fat_pct_estimate' => 19.5, 'body_fat_range' => '18–21%',
                    'muscle_symmetry' => 'متوازن', 'posture_notes' => 'جيد', 'strengths' => ['أكتاف جيدة'], 'focus_areas' => ['البطن'],
                    'changes_vs_previous' => 'first scan', 'progress_trend' => 'first_scan', 'recommended_calories' => 2300,
                    'recommended_protein_g' => 150, 'training_focus' => ['تمارين الجذع'], 'feedback' => 'بداية ممتازة!',
                ],
                default => [],
            };

            return Http::response([
                'candidates' => [['content' => ['parts' => [['text' => json_encode($json, JSON_UNESCAPED_UNICODE)]]], 'finishReason' => 'STOP']],
                'usageMetadata' => ['totalTokenCount' => 321],
            ]);
        });
    }

    private function member(): User
    {
        return User::query()->where('email', 'demo@fitwizz.test')->firstOrFail();
    }

    private function wav(): UploadedFile
    {
        $samples = str_repeat("\x00\x00", 16000); // 1 s of silence, 16 kHz mono
        $header = 'RIFF' . pack('V', 36 + strlen($samples)) . 'WAVEfmt ' . pack('VvvVVvv', 16, 1, 1, 16000, 32000, 2, 16) . 'data' . pack('V', strlen($samples));

        return UploadedFile::fake()->createWithContent('voice.wav', $header . $samples);
    }

    private function png(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG));
    }

    public function test_voice_command_is_transcribed_saved_and_navigates(): void
    {
        $member = $this->member();
        $this->actingAs($member);
        $before = ['meals' => $member->mealLogs()->count(), 'water' => $member->waterIntakes()->count(), 'bp' => $member->bloodPressureReadings()->count()];

        $this->voice = [
            'transcript' => 'أكلت صدر دجاج مع رز وشربت لترين ماء، ضغطي 12/8 ونمت 7 ساعات، افتح لي تمارين اليوم',
            'language' => 'ar',
            'translation' => 'I ate chicken breast with rice and drank two liters of water, my pressure is 12/8, I slept 7 hours, open today\'s workout',
            'actions' => [
                ['type' => 'log_meal', 'meal' => ['meal_type' => 'lunch', 'description' => 'صدر دجاج مع رز', 'calories' => 650, 'protein_g' => 48, 'carbs_g' => 70, 'fats_g' => 14, 'confidence' => 'medium']],
                ['type' => 'log_biometrics', 'biometrics' => ['water_ml' => 2000, 'systolic' => 12, 'diastolic' => 8, 'sleep_hours' => 7]],
                ['type' => 'navigate_to', 'navigate' => ['page' => 'workout_today']],
            ],
            'reply' => 'سجّلت وجبتك والماء وضغطك ونومك. أحسنت!',
        ];

        Livewire::test(GlobalVoiceCoach::class)
            ->set('audio', $this->wav())
            ->call('processAudio', 6, '/member')
            ->assertHasNoErrors()
            ->assertDispatched('voice-coach-reply', fn ($name, $p) => str_contains($p['text'], 'سجّلت') && $p['lang'] === 'ar' && is_string($p['navigate']))
            ->assertDispatched('ai-data-saved');

        $this->assertSame($before['meals'] + 1, $member->mealLogs()->count());
        $this->assertSame($before['water'] + 1, $member->waterIntakes()->count());
        $this->assertSame($before['bp'] + 1, $member->bloodPressureReadings()->count());
        $bp = $member->bloodPressureReadings()->latest('id')->first();
        $this->assertSame([120, 80], [$bp->systolic, $bp->diastolic]); // "12/8" → 120/80

        $log = AiVoiceLog::query()->latest('id')->firstOrFail();
        $this->assertSame('ok', $log->status);
        $this->assertStringStartsWith("voice_logs/{$member->id}/", (string) $log->audio_path);
        Storage::disk('local')->assertExists($log->audio_path);
        $this->assertNotEmpty($log->translation);
        $this->assertSame($log->audio_path, MealLog::query()->latest('id')->first()->voice_audio_path);

        Http::assertSent(fn (Request $r) => $r->hasHeader('x-goog-api-key', 'test-key')
            && ($r->data()['contents'][0]['parts'][0]['inline_data']['mime_type'] ?? null) === 'audio/wav'
            && ($r->data()['generationConfig']['responseMimeType'] ?? null) === 'application/json');

        // Owner can play the recording, another user cannot.
        $this->get($log->audioUrl())->assertOk();
        $this->actingAs(User::query()->where('email', 'karim@fitwizz.test')->first())->get($log->audioUrl())->assertForbidden();
    }

    public function test_typed_workout_command_logs_sets_and_rejects_implausible_values(): void
    {
        $member = $this->member();
        $this->actingAs($member);
        $exercise = \App\Models\Exercise::query()->where('slug', 'goblet-squat')->firstOrFail();

        $this->voice = [
            'transcript' => 'did 3 sets of 12 goblet squats with 16 kg, pressure 300/200', 'language' => 'en', 'translation' => '...',
            'actions' => [
                ['type' => 'log_workout', 'workout' => ['exercise_name' => 'Goblet squat', 'sets' => 3, 'reps' => 12, 'weight_kg' => 16]],
                ['type' => 'log_biometrics', 'biometrics' => ['systolic' => 300, 'diastolic' => 200]],
            ],
            'reply' => 'Great work!',
        ];

        Livewire::test(GlobalVoiceCoach::class)->set('text', $this->voice['transcript'])->call('sendText', '/member')->assertHasNoErrors();

        $this->assertSame(3, \App\Models\SetLog::query()->where('exercise_id', $exercise->id)->where('reps', 12)->count());
        $this->assertSame(0, $member->bloodPressureReadings()->where('systolic', 300)->count());
        $log = AiVoiceLog::query()->latest('id')->first();
        $this->assertFalse(collect($log->results['items'])->firstWhere('type', 'blood_pressure')['ok']);
        $this->assertStringContainsString(__('ai.saved.some_skipped'), $log->reply_text);
    }

    public function test_free_user_quota_and_gemini_offline_are_handled(): void
    {
        $free = User::query()->where('email', 'karim@fitwizz.test')->firstOrFail();
        $this->actingAs($free);
        Setting::set(GeminiMultimodalCoachService::SETTING_FREE_LIMIT, '1');
        $this->voice = ['transcript' => 'hi', 'language' => 'en', 'translation' => 'مرحبا', 'actions' => [], 'reply' => 'Hello!'];

        Livewire::test(GlobalVoiceCoach::class)->set('text', 'hello')->call('sendText')->assertDispatched('voice-coach-reply', text: 'Hello!');
        Livewire::test(GlobalVoiceCoach::class)->set('text', 'hello again')->call('sendText')
            ->assertDispatched('voice-coach-reply', fn ($n, $p) => ($p['error'] ?? false) && $p['text'] === __('ai.errors.limit'));

        $this->actingAs($this->member());
        Http::fake(fn () => throw new ConnectionException('offline'));
        Livewire::test(GlobalVoiceCoach::class)->set('text', 'water 500ml')->call('sendText')
            ->assertDispatched('voice-coach-reply', fn ($n, $p) => ($p['error'] ?? false) && $p['text'] === __('ai.errors.unreachable'))
            ->assertStatus(200);
    }

    public function test_meal_photo_is_analysed_and_saved(): void
    {
        $member = $this->member();
        $this->actingAs($member);
        $this->get('/member/nutrition')->assertOk()->assertSee(__('ai.meal.title'))->assertSee('fitwizzVoiceCoach', false);

        Livewire::test(NutritionTracker::class)
            ->set('photo', $this->png('plate.png'))
            ->call('analyze')
            ->assertHasNoErrors()
            ->assertDispatched('toast', type: 'success');

        $meal = $member->mealLogs()->latest('id')->firstOrFail();
        $this->assertSame([720, 'photo', 'lunch'], [$meal->calories, $meal->source, $meal->meal_type]);
        Storage::disk('local')->assertExists($meal->meal_image_path);
        $this->get($meal->imageUrl())->assertOk();
        $this->get('/member/nutrition')->assertSee('كسكسي بالدجاج والخضر');
    }

    public function test_body_scan_is_analysed_applied_and_compared(): void
    {
        $member = $this->member();
        $this->actingAs($member);
        $this->get('/member/body-scan')->assertOk()->assertSee('fitwizzBodyScan', false);

        $scan = fn () => Livewire::test(ScanCamera::class)
            ->set('front', $this->png('front.png'))->set('side', $this->png('side.png'))->set('back', $this->png('back.png'))
            ->set('weight', 77.5)->set('consent', true)
            ->call('analyze')->assertHasNoErrors();

        $scan();
        $first = BodyScan::query()->latest('id')->firstOrFail();
        $this->assertSame(['analyzed', 19.5, 2300], [$first->status, $first->body_fat_pct_estimate, $first->recommended_calories]);
        $member->refresh()->load('profile', 'activePlan');
        $this->assertSame(2300, (int) $member->profile->calorie_target_kcal);
        $this->assertSame(77.5, (float) $member->profile->weight_kg);
        $this->assertSame(['تمارين الجذع'], $member->activePlan->meta['ai_focus']['training_focus']);
        foreach (BodyScan::VIEWS as $v) {
            $this->get($first->imageUrl($v))->assertOk();
        }

        // Second scan sends the previous photos for comparison (3 new + 2 previous images).
        $scan();
        Http::assertSent(fn (Request $r) => isset($r->data()['generationConfig']['responseSchema']['properties']['usable'])
            && collect($r->data()['contents'][0]['parts'])->whereNotNull('inline_data')->count() === 5);

        // Consent is required.
        Livewire::test(ScanCamera::class)->set('front', $this->png('f.png'))->set('side', $this->png('s.png'))
            ->call('analyze')->assertHasErrors(['consent']);
    }

    public function test_admin_ai_screens(): void
    {
        $member = $this->member();
        $this->actingAs($member);
        $this->voice = ['transcript' => 'شربت كاس ماء', 'language' => 'ar', 'translation' => 'I drank a glass of water',
            'actions' => [['type' => 'log_biometrics', 'biometrics' => ['water_ml' => 250]]], 'reply' => 'تمام'];
        Livewire::test(GlobalVoiceCoach::class)->set('audio', $this->wav())->call('processAudio', 2);
        Livewire::test(NutritionTracker::class)->set('description', 'omelette 3 eggs')->call('analyze');
        Livewire::test(ScanCamera::class)->set('front', $this->png('f.png'))->set('side', $this->png('s.png'))->set('consent', true)->call('analyze');

        $admin = User::query()->where('email', 'admin@laghouatcycle.com')->firstOrFail();
        $this->actingAs($admin);
        $log = AiVoiceLog::query()->where('input_type', 'voice')->firstOrFail();
        $meal = MealLog::query()->latest('id')->firstOrFail();
        $scan = BodyScan::query()->latest('id')->firstOrFail();

        foreach (['/admin/ai-voice-logs', "/admin/ai-voice-logs/{$log->id}", '/admin/meal-logs', "/admin/meal-logs/{$meal->id}/edit",
            '/admin/body-scans', "/admin/body-scans/{$scan->id}", '/admin/ai-coach-settings', $log->audioUrl(), $scan->imageUrl('front')] as $url) {
            $this->get($url)->assertOk();
        }

        Livewire::test(AiCoachSettings::class)
            ->set('data.system_prompt', 'You are Coach Amine. Answer in Darija.')
            ->set('data.free_limit', 7)
            ->call('save')->assertHasNoErrors();
        $this->assertSame('You are Coach Amine. Answer in Darija.', app(GeminiMultimodalCoachService::class)->persona());
        $this->assertSame('7', (string) Setting::get(GeminiMultimodalCoachService::SETTING_FREE_LIMIT));
    }
}
