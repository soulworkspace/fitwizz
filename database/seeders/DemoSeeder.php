<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Onboarding\CompleteOnboarding;
use App\Actions\Plan\GenerateStarterPlan;
use App\Enums\GoalType;
use App\Models\CoachClientLink;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/** Demo member with a generated plan + an approved coach with consented access. Not for production. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $cfg = config('fitwizz.demo');

        $member = User::query()->updateOrCreate(
            ['email' => $cfg['email']],
            ['name' => 'Demo / تجريبي', 'phone' => $cfg['phone'], 'password' => $cfg['password'], 'is_active' => true, 'locale' => 'ar'],
        );
        $member->syncRoles(Role::findOrCreate(User::ROLE_MEMBER, 'web'));

        app(CompleteOnboarding::class)->execute(
            $member,
            [
                'birth_date' => now()->subYears(28)->toDateString(),
                'sex' => 'male',
                'height_cm' => 176,
                'weight_kg' => 78.5,
                'activity_level' => 'light',
                'experience_level' => 'beginner',
                'training_location' => 'home',
                'equipment' => ['dumbbell', 'band'],
                'timezone' => 'Africa/Algiers',
            ],
            GoalType::GeneralFitness,
            [
                'diet_type' => 'omnivore', 'allergies' => [], 'avoided_foods' => [],
                'training_days' => [1, 3, 5, 6], 'session_minutes' => 45, 'budget' => 'medium',
            ],
            [
                'conditions' => [], 'symptoms' => [], 'injuries' => [],
                'recent_surgery' => false, 'doctor_advised_no_exercise' => false, 'pregnant' => false,
                'postpartum' => false, 'takes_medication' => false, 'joint_pain_worse_with_activity' => false,
            ],
        );

        if (! $member->workoutPlans()->exists()) {
            app(GenerateStarterPlan::class)->execute($member->fresh());
        }

        if (! $member->reminders()->exists()) {
            $member->reminders()->createMany([
                ['type' => 'water', 'time_of_day' => '10:00:00', 'days' => [1, 2, 3, 4, 5, 6, 7], 'channel' => 'in_app'],
                ['type' => 'workout', 'time_of_day' => '18:00:00', 'days' => [1, 3, 5, 6], 'channel' => 'in_app'],
            ]);
        }

        $coach = User::query()->updateOrCreate(
            ['email' => $cfg['coach_email']],
            ['name' => 'Coach Demo', 'phone' => $cfg['coach_phone'], 'password' => $cfg['password'], 'is_active' => true, 'locale' => 'ar'],
        );
        $coach->syncRoles(Role::findOrCreate(User::ROLE_COACH, 'web'));

        $link = CoachClientLink::query()->where('coach_id', $coach->id)->where('client_id', $member->id)->first()
            ?? new CoachClientLink();
        $link->forceFill([
            'coach_id' => $coach->id,
            'client_id' => $member->id,
            'scopes' => ['plans', 'logs', 'progress'],
            'consent_granted_at' => now(),
            'revoked_at' => null,
        ])->save();

        $this->command?->info("Demo member: {$cfg['email']} / {$cfg['password']} — Demo coach: {$cfg['coach_email']}");
    }
}
