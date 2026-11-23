<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Onboarding\CompleteOnboarding;
use App\Actions\Plan\GenerateStarterPlan;
use App\Enums\GoalType;
use App\Enums\PlanStatus;
use App\Enums\RiskLevel;
use App\Exceptions\SafetyGateException;
use App\Models\CoachClientLink;
use App\Models\User;
use Database\Seeders\ExerciseSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SafetyAndPlanTest extends TestCase
{
    use RefreshDatabase;

    private const CLEAR = [
        'conditions' => [], 'symptoms' => [], 'injuries' => [],
        'recent_surgery' => false, 'doctor_advised_no_exercise' => false, 'pregnant' => false,
        'postpartum' => false, 'takes_medication' => false, 'joint_pain_worse_with_activity' => false,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleAndPermissionSeeder::class, ExerciseSeeder::class]);
    }

    private function member(array $answers = self::CLEAR): User
    {
        $user = User::factory()->create();
        $user->assignRole(User::ROLE_MEMBER);

        app(CompleteOnboarding::class)->execute($user, [
            'birth_date' => now()->subYears(30)->toDateString(), 'sex' => null, 'height_cm' => 170, 'weight_kg' => 70.0,
            'activity_level' => 'light', 'experience_level' => 'beginner', 'training_location' => 'home',
            'equipment' => [], 'timezone' => 'Africa/Algiers',
        ], GoalType::GeneralFitness, [
            'diet_type' => 'omnivore', 'allergies' => [], 'avoided_foods' => [],
            'training_days' => [1, 3, 5], 'session_minutes' => 45, 'budget' => 'medium',
        ], $answers);

        return $user->fresh();
    }

    public function test_landing_and_static_pages_render(): void
    {
        foreach (['home', 'help', 'safety', 'terms', 'privacy', 'login', 'register', 'coach.login', 'coach.register'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_clear_member_gets_a_seven_day_plan(): void
    {
        $plan = app(GenerateStarterPlan::class)->execute($this->member());

        $this->assertSame(PlanStatus::Active, $plan->status);
        $this->assertCount(7, $plan->days);
        $this->assertSame(3, $plan->strength_days);
    }

    public function test_red_flag_symptom_blocks_auto_prescription(): void
    {
        $user = $this->member(['symptoms' => ['chest_pain']] + self::CLEAR);

        $this->assertSame(RiskLevel::Referral, $user->latestScreening->risk_level);
        $this->expectException(SafetyGateException::class);
        app(GenerateStarterPlan::class)->execute($user);
    }

    public function test_knee_injury_excludes_knee_exercises(): void
    {
        $plan = app(GenerateStarterPlan::class)->execute($this->member(['injuries' => ['knee']] + self::CLEAR));
        $tags = $plan->days->flatMap->items->flatMap(fn ($i) => $i->exercise->contraindications);

        $this->assertNotContains('knee', $tags->all());
        $this->assertSame(RiskLevel::Caution, $plan->risk_level);
    }

    public function test_member_portal_pages_render(): void
    {
        $user = $this->member();
        app(GenerateStarterPlan::class)->execute($user);

        foreach (['dashboard', 'plan', 'progress', 'exercises', 'learn', 'reminders', 'reports', 'safety', 'settings'] as $page) {
            $this->actingAs($user)->get(route('member.' . $page))->assertOk();
        }
    }

    public function test_portals_are_isolated(): void
    {
        $member = $this->member();
        $coach = User::factory()->create();
        $coach->assignRole(User::ROLE_COACH);

        $this->actingAs($member)->get(route('coach.dashboard'))->assertForbidden();
        $this->actingAs($coach)->get(route('member.dashboard'))->assertForbidden();
    }

    public function test_coach_sees_client_only_with_consent(): void
    {
        $member = $this->member();
        app(GenerateStarterPlan::class)->execute($member);
        $coach = User::factory()->create();
        $coach->assignRole(User::ROLE_COACH);

        $this->actingAs($coach)->get(route('coach.clients.show', $member))->assertNotFound();

        (new CoachClientLink())->forceFill([
            'coach_id' => $coach->id, 'client_id' => $member->id,
            'scopes' => ['plans'], 'consent_granted_at' => now(),
        ])->save();

        $this->actingAs($coach)->get(route('coach.clients.show', $member))->assertOk();
    }

    public function test_inactive_coach_cannot_enter_portal(): void
    {
        $coach = User::factory()->inactive()->create();
        $coach->assignRole(User::ROLE_COACH);

        $this->actingAs($coach)->get(route('coach.dashboard'))->assertRedirect(route('coach.login'));
    }
}
