<?php

declare(strict_types=1);

namespace App\Actions\Safety;

use App\Enums\PlanStatus;
use App\Enums\RiskLevel;
use App\Exceptions\SafetyGateException;
use App\Models\SafetyScreening;
use App\Services\Safety\SafetyScreeningService;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SubmitSafetyScreening
{
    public function __construct(private readonly SafetyScreeningService $screening) {}

    /** @param array<string, mixed> $answers validated via SafetyScreeningService::rules() */
    public function execute(User $user, array $answers): SafetyScreening
    {
        $profile = $user->profile ?? throw SafetyGateException::profileIncomplete();
        $assessment = $this->screening->assess($answers, $profile);

        return DB::transaction(function () use ($user, $assessment): SafetyScreening {
            $screening = $user->safetyScreenings()->create([
                'answers' => $assessment->answers,
                'risk_level' => $assessment->risk,
                'referral_required' => $assessment->referralRequired(),
                'flags' => $assessment->flags,
                'contraindications' => $assessment->contraindications,
                'supplements_restricted' => $assessment->supplementsRestricted,
                'is_minor' => $assessment->isMinor,
                'screened_at' => now(),
                'expires_at' => $assessment->expiresAt,
            ]);

            // An active plan built under a lower risk level is no longer safe to follow.
            $lowerRisks = array_values(array_filter(
                RiskLevel::values(),
                static fn (string $r): bool => RiskLevel::from($r)->severity() < $assessment->risk->severity(),
            ));
            if ($lowerRisks !== []) {
                $user->workoutPlans()
                    ->where('status', PlanStatus::Active->value)
                    ->whereIn('risk_level', $lowerRisks)
                    ->update(['status' => PlanStatus::Suspended->value]);
            }

            return $screening;
        });
    }
}
