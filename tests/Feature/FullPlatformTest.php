<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\SubscriptionStatus;
use App\Filament\Resources\SubscriptionResource\Pages\ListSubscriptions;
use App\Livewire\Assistant\Chat as AssistantChat;
use App\Livewire\Billing\Upgrade;
use App\Livewire\Chat\Room;
use App\Livewire\Coach\Profile as CoachProfilePage;
use App\Livewire\Health\Tracker;
use App\Livewire\MyCoach\Review;
use App\Livewire\Reports\Index as ReportsIndex;
use App\Models\ChatMessage;
use App\Models\CoachProfile;
use App\Models\Exercise;
use App\Models\Report;
use App\Models\Subscription;
use App\Models\User;
use App\Models\VideoCall;
use Database\Seeders\DatabaseSeeder;
use Filament\Pages\Auth\Login as FilamentLogin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * End-to-end smoke test of every portal with the real seeders (admin, coach, Pro member, free members).
 * Each visited URL is recorded so the run prints a route → status report.
 */
final class FullPlatformTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'password123';

    private const ADMIN_PASSWORD = 'StrongSecurePassword2026!';

    /** @var array<int, string> */
    private static array $report = [];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'fitwizz.demo.enabled' => true,
            'fitwizz.demo.password' => self::PASSWORD,
            'fitwizz.super_admin' => ['name' => 'FITWIZZ Admin', 'email' => 'admin@laghouatcycle.com', 'phone' => '0550112233', 'password' => self::ADMIN_PASSWORD],
            'services.gemini.key' => 'test-key',
            'fitwizz.manual_payment' => ['account_name' => 'FITWIZZ', 'ccp_account' => '0012345678', 'ccp_key' => '90', 'baridimob_rip' => '00799999001234567890'],
        ]);
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public static function tearDownAfterClass(): void
    {
        $file = dirname(__DIR__, 2) . '/storage/logs/route-report.txt';
        @file_put_contents($file, implode("\n", self::$report) . "\n", FILE_APPEND);
        parent::tearDownAfterClass();
    }

    /** Livewire::test() runs outside the HTTP kernel; login components need a session on the request. */
    private function withSessionOnRequest(): void
    {
        $this->app['request']->setLaravelSession($this->app['session.store']);
    }

    /**
     * Real browser-style login: GET the Livewire login page, then POST its snapshot to /livewire/update
     * with the credentials and an `authenticate` call — exactly what the browser does.
     */
    private function livewireLogin(string $page, string $login, string $password): ?string
    {
        $html = (string) $this->get($page)->assertOk()->getContent();
        preg_match('/wire:snapshot="([^"]+)"/', $html, $snap);
        preg_match('/<meta name="csrf-token" content="([^"]+)"/', $html, $csrf);
        $this->assertNotEmpty($snap, "No Livewire component on {$page}");

        $response = $this->withHeaders(['X-Livewire' => '1'])->postJson('/livewire/update', [
            '_token' => $csrf[1] ?? csrf_token(),
            'components' => [[
                'snapshot' => html_entity_decode($snap[1], ENT_QUOTES),
                'updates' => ['login' => $login, 'password' => $password],
                'calls' => [['path' => '', 'method' => 'authenticate', 'params' => []]],
            ]],
        ]);
        $response->assertOk();

        return $response->json('components.0.effects.redirect');
    }

    /** A real (tiny) PNG without needing the GD extension. */
    private function fakePng(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    private function visit(string $who, string $url, int $expected = 200): void
    {
        $response = $this->get($url);
        $status = $response->getStatusCode();
        self::$report[] = sprintf('%-8s %-4s %s', $who, $status, $url);
        $this->assertSame($expected, $status, "{$who} GET {$url} returned {$status}" . ($status >= 500 ? "\n" . mb_substr((string) $response->getContent(), 0, 1500) : ''));
    }

    /* ------------------------------------------------------------------ Public */

    public function test_public_pages_and_language_switch(): void
    {
        foreach (['/', '/help', '/safety', '/terms', '/privacy', '/login', '/register', '/coach/login', '/coach/register', '/admin/login'] as $url) {
            $this->visit('guest', $url);
        }

        $this->get('/locale/en')->assertRedirect();
        $this->visit('guest-en', '/');
        $this->get('/')->assertSee('lang="en"', false)->assertSee('dir="ltr"', false);

        $this->get('/locale/ar')->assertRedirect();
        $this->get('/')->assertSee('dir="rtl"', false);

        // Protected areas redirect guests to login.
        $this->visit('guest', '/member', 302);
        $this->visit('guest', '/coach', 302);
        $this->visit('guest', '/admin', 302);
    }

    /* ------------------------------------------------------------------ Admin */

    public function test_admin_logs_in_and_every_filament_screen_works(): void
    {
        $this->withSessionOnRequest();
        Livewire::test(FilamentLogin::class)
            ->fillForm(['email' => 'admin@laghouatcycle.com', 'password' => self::ADMIN_PASSWORD])
            ->call('authenticate')
            ->assertHasNoFormErrors();
        $this->assertAuthenticated();

        $admin = $this->user('admin@laghouatcycle.com');
        $this->actingAs($admin);

        $exercise = Exercise::query()->where('slug', 'bodyweight-squat')->firstOrFail();
        $pending = Subscription::query()->where('status', SubscriptionStatus::Pending->value)->firstOrFail();
        $review = $this->user('coach@fitwizz.test')->coachReviews()->firstOrFail();

        foreach ([
            '/admin', '/admin/users', '/admin/users/create', "/admin/users/{$admin->id}/edit",
            '/admin/exercises', '/admin/exercises/create', "/admin/exercises/{$exercise->id}/edit",
            '/admin/safety-screenings', '/admin/settings',
            '/admin/coach-reviews', "/admin/coach-reviews/{$review->id}/edit",
            '/admin/subscriptions', "/admin/subscriptions/{$pending->id}",
            '/admin/subscription-plans', '/admin/subscription-plans/create',
            "/billing/receipts/{$pending->id}",
        ] as $url) {
            $this->visit('admin', $url);
        }

        // Confirm the BaridiMob transfer → member becomes Pro.
        Livewire::test(ListSubscriptions::class)
            ->callTableAction('approve', $pending, data: ['note' => 'Receipt verified'])
            ->assertHasNoTableActionErrors();

        $pending->refresh();
        $this->assertSame(SubscriptionStatus::Active, $pending->status);
        $this->assertTrue($pending->user->fresh()->isPro());
        self::$report[] = 'admin    OK   approve BaridiMob subscription → member is Pro';
    }

    /* ------------------------------------------------------------------ Coach */

    public function test_coach_portal_chat_and_video_call(): void
    {
        $redirect = $this->livewireLogin('/coach/login', 'coach@fitwizz.test', self::PASSWORD);
        $this->assertAuthenticatedAs($this->user('coach@fitwizz.test'));
        self::$report[] = 'coach    OK   real login via /coach/login → ' . $redirect;

        $coach = $this->user('coach@fitwizz.test');
        $member = $this->user('demo@fitwizz.test');
        $free = $this->user('karim@fitwizz.test');
        $this->actingAs($coach);

        foreach (['/coach', "/coach/clients/{$member->id}", '/coach/profile', "/coach/chat/{$member->id}", "/coach/chat/{$free->id}"] as $url) {
            $this->visit('coach', $url);
        }

        // Coach cannot open unrelated users or member pages.
        $this->visit('coach', '/member', 403);

        // Profile with location.
        Livewire::test(CoachProfilePage::class)
            ->set('city', 'الأغواط')->set('latitude', '33.8')->set('longitude', '2.865')
            ->call('save')->assertHasNoErrors();
        $this->assertNotNull(CoachProfile::query()->where('user_id', $coach->id)->first()->mapEmbedUrl());

        // Chat with the Pro member: text + photo + video call.
        $before = ChatMessage::query()->where('sender_id', $coach->id)->count();
        Livewire::test(Room::class, ['peer' => $member])
            ->set('body', 'كيف كان تمرين اليوم؟')->call('send')->assertHasNoErrors()
            ->set('photo', $this->fakePng('form.png'))->call('send')->assertHasNoErrors()
            ->call('startCall')->assertDispatched('open-call');

        $this->assertSame($before + 3, ChatMessage::query()->where('sender_id', $coach->id)->count()); // text, image, call notice
        $this->assertTrue(VideoCall::query()->latest('id')->first()->isLive());
        $image = ChatMessage::query()->whereNotNull('image_path')->latest('id')->first();
        $this->visit('coach', "/chat/media/{$image->id}");

        // Free member: chat is locked for both sides.
        Livewire::test(Room::class, ['peer' => $free])
            ->set('body', 'hi')->call('send')
            ->assertSee(__('pro.chat.locked_coach'));
        $this->assertSame(0, ChatMessage::query()->where('sender_id', $coach->id)->where('body', 'hi')->count());

        self::$report[] = 'coach    OK   login, profile+location save, chat text/photo, video call room';
    }

    /* ------------------------------------------------------------------ Member (Pro) */

    public function test_member_full_journey(): void
    {
        $redirect = $this->livewireLogin('/login', 'demo@fitwizz.test', self::PASSWORD);
        $this->assertAuthenticatedAs($this->user('demo@fitwizz.test'));
        self::$report[] = 'member   OK   real login via /login → ' . $redirect;

        $member = $this->user('demo@fitwizz.test');
        $coach = $this->user('coach@fitwizz.test');
        $this->actingAs($member);

        $day = $member->activePlan->days()->whereHas('items')->firstOrFail();

        foreach ([
            '/dashboard' => 302, '/member' => 200, '/member/plan' => 200, "/member/workout/{$day->id}" => 200,
            '/member/progress' => 200, '/member/exercises' => 200, '/member/learn' => 200, '/member/reminders' => 200,
            '/member/reports' => 200, '/member/safety' => 200, '/member/settings' => 200, '/member/coach' => 200,
            '/member/chat' => 200, "/member/chat/{$coach->id}" => 200, '/member/assistant' => 200,
            '/member/health' => 200, '/member/upgrade' => 200, '/member/upgrade?status=success' => 200,
        ] as $url => $code) {
            $this->visit('member', $url, $code);
        }
        $this->get('/member/plan')->assertSee(__('pro.exercise.how_to'));

        // Health tracking.
        Livewire::test(Tracker::class)
            ->call('addWater', 250)->call('addWater', 500)
            ->set('systolic', 185)->set('diastolic', 122)->set('pulse', 90)->call('saveBloodPressure')->assertHasNoErrors()
            ->assertDispatched('toast', type: 'error') // crisis alert
            ->set('sleepHours', 7.5)->set('sleepQuality', 4)->set('recovery', 4)->call('saveSleep')->assertHasNoErrors()
            ->call('setRange', 90)->assertSet('range', 90);
        $this->assertSame('crisis', $member->bloodPressureReadings()->latest('id')->first()->category);

        // AI assistant (Gemini faked).
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'جرّب **البرغل** بدل الأرز.']]]]],
            'usageMetadata' => ['totalTokenCount' => 42],
        ])]);
        Livewire::test(AssistantChat::class)
            ->set('question', 'ماذا آكل بدل الأرز؟')->call('ask')->assertHasNoErrors()
            ->assertSee('البرغل');
        Http::assertSent(fn ($req) => str_contains($req->url(), 'generateContent') && $req->hasHeader('x-goog-api-key', 'test-key')
            && str_contains(json_encode($req->data()), 'Active plan'));

        // Gemini unreachable → friendly toast, page keeps working.
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('offline'));
        Livewire::test(AssistantChat::class)
            ->set('question', 'test offline')->call('ask')
            ->assertDispatched('toast', type: 'error')->assertStatus(200);

        // Chat with coach.
        Livewire::test(Room::class, ['peer' => $coach])
            ->set('body', 'شكراً كوتش')->call('send')->assertHasNoErrors()
            ->call('startCall')->assertDispatched('open-call');

        // Review the coach.
        Livewire::test(Review::class, ['coachId' => $coach->id])
            ->call('setRating', 4)->set('comment', 'ممتاز')->call('save')->assertHasNoErrors();
        $this->assertSame(1, $coach->coachReviews()->where('member_id', $member->id)->count());

        // PDF report via mPDF.
        Livewire::test(ReportsIndex::class)->call('generate')->assertHasNoErrors();
        $report = Report::query()->where('user_id', $member->id)->latest('id')->firstOrFail();
        $pdf = $this->get("/member/reports/{$report->id}/download");
        self::$report[] = sprintf('%-8s %-4s %s', 'member', $pdf->getStatusCode(), "/member/reports/{$report->id}/download (PDF)");
        $pdf->assertOk();
        $this->assertStringContainsString('pdf', strtolower((string) $pdf->headers->get('content-type')));

        self::$report[] = 'member   OK   login, health (water/BP alert/sleep/90d), Gemini ask + offline fallback, chat, call, review, mPDF report';
    }

    /* ------------------------------------------------------------------ Member (free) */

    public function test_free_member_is_sent_to_upgrade_and_can_pay_by_ccp(): void
    {
        $free = $this->user('karim@fitwizz.test');
        $this->actingAs($free);

        $this->visit('free', '/member/chat', 302);
        $this->get('/member/chat')->assertRedirect(route('member.upgrade', ['feature' => 'coach_chat']));
        $this->visit('free', '/member/upgrade?feature=coach_chat');
        $this->visit('free', '/member/health');
        $this->visit('free', '/member/assistant');

        Livewire::test(Tracker::class)->call('setRange', 30)->assertRedirect(route('member.upgrade', ['feature' => 'biometric_analytics']));

        $plan = \App\Models\SubscriptionPlan::query()->where('slug', 'pro-monthly')->firstOrFail();
        Livewire::test(Upgrade::class)
            ->call('choosePlan', $plan->id)
            ->call('chooseMethod', 'ccp')
            ->set('payerName', 'Karim Haddad')
            ->set('transferRef', 'CCP-123')
            ->set('receipt', $this->fakePng('receipt.png'))
            ->call('subscribe')
            ->assertHasNoErrors();

        $sub = $free->subscriptions()->latest('id')->firstOrFail();
        $this->assertSame(SubscriptionStatus::Pending, $sub->status);
        Storage::disk('local')->assertExists($sub->receipt_path);

        // The member cannot see somebody else's receipt.
        $other = Subscription::query()->where('user_id', '!=', $free->id)->whereNotNull('receipt_path')->firstOrFail();
        $this->visit('free', "/billing/receipts/{$other->id}", 403);

        self::$report[] = 'free     OK   locked features → upgrade page, CCP receipt submitted (pending)';
    }

    /* ------------------------------------------------------------------ Webhooks */

    public function test_payment_webhooks_reject_unsigned_requests(): void
    {
        config(['services.chargily.secret' => 'sk_test', 'services.stripe.webhook_secret' => 'whsec_test']);
        $this->postJson('/webhooks/chargily', ['type' => 'checkout.paid'])->assertStatus(403);
        $this->postJson('/webhooks/stripe', ['type' => 'checkout.session.completed'])->assertStatus(400);

        // Correctly signed Chargily webhook activates the subscription.
        $user = $this->user('karim@fitwizz.test');
        $plan = \App\Models\SubscriptionPlan::query()->firstOrFail();
        $sub = new Subscription();
        $sub->forceFill(['user_id' => $user->id, 'plan_id' => $plan->id, 'status' => 'pending', 'payment_method' => 'chargily',
            'amount' => $plan->price_dzd, 'currency' => 'DZD', 'provider_ref' => 'chk_123'])->save();
        $payload = json_encode(['type' => 'checkout.paid', 'data' => ['id' => 'chk_123', 'amount' => $plan->price_dzd]]);
        $this->call('POST', '/webhooks/chargily', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_SIGNATURE' => hash_hmac('sha256', $payload, 'sk_test'),
        ], $payload)->assertOk();
        $this->assertSame(SubscriptionStatus::Active, $sub->fresh()->status);
        self::$report[] = 'webhook  OK   unsigned rejected (403/400), signed Chargily payment activates Pro';
    }
}
