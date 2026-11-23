<?php

declare(strict_types=1);

namespace App\Services\Education;

use App\Models\User;

/**
 * Education only — never recommends, doses, or "adds" a supplement to a plan.
 * Text lives in lang/{ar,en}/supplements.php.
 */
final class SupplementEducationService
{
    public const TOPICS = ['creatine', 'whey', 'pre_workout'];

    /**
     * @return list<array{key: string, title: string, summary: string, evidence: string, cautions: string,
     *                    clinician_warning: bool, warning_reasons: list<string>}>
     */
    public function forUser(User $user): array
    {
        $user->loadMissing(['profile', 'latestScreening']);
        $screening = $user->latestScreening;
        $answers = $screening?->answers ?? [];

        $reasons = array_values(array_filter([
            ($user->profile?->isMinor() ?? true) ? 'minor' : null,
            ($answers['pregnant'] ?? false) || ($answers['postpartum'] ?? false) ? 'pregnancy' : null,
            ($answers['takes_medication'] ?? false) ? 'medication' : null,
            ($answers['conditions'] ?? []) !== [] ? 'medical_condition' : null,
            $screening === null ? 'not_screened' : null,
        ]));
        $restricted = $reasons !== [] || ($screening?->supplements_restricted ?? true);

        return array_map(static fn (string $key): array => [
            'key' => $key,
            'title' => __("supplements.{$key}.title"),
            'summary' => __("supplements.{$key}.summary"),
            'evidence' => __("supplements.{$key}.evidence"),
            'cautions' => __("supplements.{$key}.cautions"),
            'clinician_warning' => $restricted,
            'warning_reasons' => array_map(static fn (string $r): string => __("supplements.reasons.{$r}"), $reasons),
        ], self::TOPICS);
    }
}
