<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\MyCoach\Show;
use App\Models\CoachClientLink;
use App\Models\CoachProfile;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class CoachLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function user(string $role, bool $active = true): User
    {
        $user = User::factory()->create(['is_active' => $active]);
        $user->assignRole($role);
        if ($role === User::ROLE_MEMBER) {
            $user->forceFill(['onboarded_at' => now()])->save();
        }

        return $user->fresh();
    }

    public function test_member_links_coach_by_code_and_sees_full_profile(): void
    {
        $member = $this->user(User::ROLE_MEMBER);
        $coach = $this->user(User::ROLE_COACH);
        $profile = CoachProfile::forCoach($coach);
        $profile->update(['headline' => 'Strength coach', 'certifications' => ['NSCA-CSCS'], 'years_experience' => 7]);

        Livewire::actingAs($member)->test(Show::class)
            ->set('identifier', strtolower($profile->code))
            ->call('link')
            ->assertHasNoErrors()
            ->assertSee($coach->name)
            ->assertSee('Strength coach')
            ->assertSee('NSCA-CSCS');

        $this->assertTrue($member->coaches()->whereKey($coach->id)->exists());
        $this->assertTrue($member->grantsCoachAccess($coach, 'plans'));
    }

    public function test_ineligible_targets_are_rejected(): void
    {
        $member = $this->user(User::ROLE_MEMBER);
        $other = $this->user(User::ROLE_MEMBER);
        $inactive = $this->user(User::ROLE_COACH, active: false);
        $closed = $this->user(User::ROLE_COACH);
        CoachProfile::forCoach($closed)->update(['accepting_clients' => false]);

        foreach ([$other->email, $inactive->email, $member->email, $closed->email, 'NOPE1234'] as $identifier) {
            Livewire::actingAs($member)->test(Show::class)
                ->set('identifier', $identifier)
                ->call('link')
                ->assertHasErrors('identifier');
        }

        $this->assertSame(0, CoachClientLink::query()->count());
    }

    public function test_replace_revokes_previous_coach_and_unlink_is_owner_only(): void
    {
        $member = $this->user(User::ROLE_MEMBER);
        [$first, $second] = [$this->user(User::ROLE_COACH), $this->user(User::ROLE_COACH)];

        $page = Livewire::actingAs($member)->test(Show::class);
        $page->set('identifier', $first->email)->call('link')->assertHasNoErrors();
        $page->set('identifier', $second->email)->set('replace', true)->call('link')->assertHasNoErrors();

        $this->assertSame([$second->id], $member->coaches()->pluck('users.id')->all());

        $link = $member->coachLinks()->active()->sole();
        $this->assertFalse($second->can('delete', $link));
        $this->assertTrue($member->can('delete', $link));

        $page->call('unlink', $link->id);
        $this->assertSame(0, $member->coaches()->count());
    }

    public function test_pages_render_in_both_locales(): void
    {
        $member = $this->user(User::ROLE_MEMBER);
        $coach = $this->user(User::ROLE_COACH);
        CoachClientLink::query()->forceCreate([
            'coach_id' => $coach->id, 'client_id' => $member->id, 'scopes' => ['plans'], 'consent_granted_at' => now(),
        ]);

        foreach (['ar' => ['مدرّبي', 'رمز المدرّب الخاص بك'], 'en' => ['My coach', 'Your coach code']] as $locale => [$memberText, $coachText]) {
            $member->forceFill(['locale' => $locale])->save();
            $coach->forceFill(['locale' => $locale])->save();
            $this->withSession(['locale' => $locale]);

            $this->actingAs($member)->get(route('member.coach'))->assertOk()->assertSee($memberText)->assertSee($coach->name);
            $this->actingAs($coach)->get(route('coach.profile'))->assertOk()->assertSee($coachText)
                ->assertSee(CoachProfile::forCoach($coach)->code);
        }
    }

    public function test_coaches_cannot_open_the_member_page(): void
    {
        $this->actingAs($this->user(User::ROLE_COACH))->get(route('member.coach'))->assertForbidden();
    }
}
