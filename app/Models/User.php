<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GoalStatus;
use App\Enums\PlanStatus;
use App\Enums\PlanTier;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory;
    use HasRoles;
    use Notifiable;

    /** Portal roles: exactly one per account (enforced by portalRole()). */
    public const ROLE_ADMIN = 'admin';

    public const ROLE_COACH = 'coach';

    public const ROLE_MEMBER = 'member';

    public const PORTAL_ROLES = [self::ROLE_ADMIN, self::ROLE_COACH, self::ROLE_MEMBER];

    /** plan_tier / onboarded_at are set by billing & onboarding actions only. */
    protected $fillable = [
        'name', 'email', 'phone', 'password', 'whatsapp', 'address', 'avatar', 'bio', 'is_active', 'locale',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'plan_tier' => PlanTier::class,
            'plan_tier_expires_at' => 'datetime',
            'onboarded_at' => 'datetime',
        ];
    }

    /* ---------------------------------------------------------------
     | FITWIZZ relations
     |--------------------------------------------------------------- */

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function preference(): HasOne
    {
        return $this->hasOne(Preference::class);
    }

    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }

    public function primaryGoal(): HasOne
    {
        return $this->hasOne(Goal::class)->ofMany(
            ['id' => 'max'],
            fn ($q) => $q->where('is_primary', true)->where('status', GoalStatus::Active->value),
        );
    }

    public function safetyScreenings(): HasMany
    {
        return $this->hasMany(SafetyScreening::class);
    }

    public function latestScreening(): HasOne
    {
        return $this->hasOne(SafetyScreening::class)->latestOfMany('screened_at');
    }

    public function workoutPlans(): HasMany
    {
        return $this->hasMany(WorkoutPlan::class);
    }

    public function activePlan(): HasOne
    {
        return $this->hasOne(WorkoutPlan::class)->ofMany(
            ['id' => 'max'],
            fn ($q) => $q->where('status', PlanStatus::Active->value),
        );
    }

    public function workoutLogs(): HasMany
    {
        return $this->hasMany(WorkoutLog::class);
    }

    public function personalRecords(): HasMany
    {
        return $this->hasMany(PersonalRecord::class);
    }

    public function bodyMeasurements(): HasMany
    {
        return $this->hasMany(BodyMeasurement::class);
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /** Links where this user is the coach. */
    public function clientLinks(): HasMany
    {
        return $this->hasMany(CoachClientLink::class, 'coach_id');
    }

    /** Links where this user is the client (member). */
    public function coachLinks(): HasMany
    {
        return $this->hasMany(CoachClientLink::class, 'client_id');
    }

    /** Coach-only: public profile shown to linked members. */
    public function coachProfile(): HasOne
    {
        return $this->hasOne(CoachProfile::class);
    }

    /** Member → coaches holding active, consented links. */
    public function coaches(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'coach_client_links', 'client_id', 'coach_id')
            ->withPivot(['id', 'scopes', 'consent_granted_at'])
            ->wherePivotNotNull('consent_granted_at')
            ->wherePivotNull('revoked_at')
            ->withTimestamps();
    }

    /** Coach → members who granted active, consented access. */
    public function clients(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'coach_client_links', 'coach_id', 'client_id')
            ->withPivot(['id', 'scopes', 'consent_granted_at'])
            ->wherePivotNotNull('consent_granted_at')
            ->wherePivotNull('revoked_at')
            ->withTimestamps();
    }

    /* ---------------------------------------------------------------
     | Pro features: reviews, billing, biometrics, AI assistant
     |--------------------------------------------------------------- */

    /** Coach-only: reviews received from members. */
    public function coachReviews(): HasMany
    {
        return $this->hasMany(CoachReview::class, 'coach_id');
    }

    /** Member: reviews written about coaches. */
    public function writtenReviews(): HasMany
    {
        return $this->hasMany(CoachReview::class, 'member_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->ofMany(
            ['ends_at' => 'max'],
            fn ($q) => $q->where('status', 'active')->where('ends_at', '>', now()),
        );
    }

    public function bloodPressureReadings(): HasMany
    {
        return $this->hasMany(BloodPressureReading::class);
    }

    public function sleepLogs(): HasMany
    {
        return $this->hasMany(SleepLog::class);
    }

    public function waterIntakes(): HasMany
    {
        return $this->hasMany(WaterIntake::class);
    }

    public function aiChatMessages(): HasMany
    {
        return $this->hasMany(AiChatMessage::class);
    }

    public function aiVoiceLogs(): HasMany
    {
        return $this->hasMany(AiVoiceLog::class);
    }

    public function mealLogs(): HasMany
    {
        return $this->hasMany(MealLog::class);
    }

    public function bodyScans(): HasMany
    {
        return $this->hasMany(BodyScan::class);
    }

    public function isPro(): bool
    {
        return $this->effectiveTier() !== PlanTier::Free;
    }

    /* ---------------------------------------------------------------
     | Portals & roles (single-role-per-account model kept from core)
     |--------------------------------------------------------------- */

    public function portalRole(): ?string
    {
        $roles = $this->roles->where('guard_name', 'web')->pluck('name')->unique()->values();

        if ($roles->count() !== 1 || ! in_array($roles->first(), self::PORTAL_ROLES, true)) {
            return null;
        }

        return $roles->first();
    }

    public function isAdmin(): bool
    {
        return $this->portalRole() === self::ROLE_ADMIN;
    }

    public function isCoach(): bool
    {
        return $this->portalRole() === self::ROLE_COACH;
    }

    public function isMember(): bool
    {
        return $this->portalRole() === self::ROLE_MEMBER;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin' && $this->is_active && $this->isAdmin();
    }

    public function portalDashboardRoute(): ?string
    {
        return match ($this->portalRole()) {
            self::ROLE_ADMIN => 'filament.admin.pages.dashboard',
            self::ROLE_COACH => 'coach.dashboard',
            self::ROLE_MEMBER => 'member.dashboard',
            default => null,
        };
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeByRole(Builder $query, string $role): void
    {
        $query->whereHas('roles', fn ($roles) => $roles->where('name', $role)->where('guard_name', 'web'));
    }

    /** Approved (active) accounts holding the coach role. */
    public function scopeEligibleCoaches(Builder $query): void
    {
        $query->byRole(self::ROLE_COACH)->active();
    }

    /* ---------------------------------------------------------------
     | FITWIZZ helpers
     |--------------------------------------------------------------- */

    public function effectiveTier(): PlanTier
    {
        $expired = $this->plan_tier_expires_at !== null && $this->plan_tier_expires_at->isPast();

        return $expired ? PlanTier::Free : ($this->plan_tier ?? PlanTier::Free);
    }

    public function isOnboarded(): bool
    {
        return $this->onboarded_at !== null;
    }

    /** True if $coach holds active, consented access with $scope over this member. */
    public function grantsCoachAccess(self $coach, string $scope): bool
    {
        return $coach->isCoach() && $coach->is_active && $this->coachLinks()
            ->where('coach_id', $coach->id)
            ->active()
            ->whereJsonContains('scopes', $scope)
            ->exists();
    }
}
