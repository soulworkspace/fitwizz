<?php

declare(strict_types=1);

namespace App\Services\Safety;

use App\Data\SafetyAssessment;
use App\Enums\RiskLevel;
use App\Models\Profile;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;

/**
 * PAR-Q+-inspired pre-participation screen. Pure & deterministic: no DB writes.
 * Conservative by design — any doubt escalates, never de-escalates.
 */
final class SafetyScreeningService
{
    public const CONDITIONS = [
        'heart_disease', 'hypertension_uncontrolled', 'hypertension_controlled', 'diabetes',
        'asthma', 'epilepsy', 'osteoporosis', 'arthritis', 'kidney_disease',
    ];

    public const SYMPTOMS = [
        'chest_pain', 'fainting', 'dizziness', 'shortness_of_breath_rest', 'palpitations', 'unexplained_weight_loss',
    ];

    public const INJURIES = ['knee', 'lower_back', 'shoulder', 'wrist', 'ankle', 'hip', 'neck'];

    public const BOOLEAN_QUESTIONS = [
        'recent_surgery', 'doctor_advised_no_exercise', 'pregnant', 'postpartum',
        'takes_medication', 'joint_pain_worse_with_activity',
    ];

    public const MIN_AGE = 13;

    private const REFERRAL_CONDITIONS = ['heart_disease', 'hypertension_uncontrolled', 'kidney_disease', 'epilepsy'];

    private const REFERRAL_SYMPTOMS = ['chest_pain', 'fainting', 'shortness_of_breath_rest', 'palpitations', 'unexplained_weight_loss'];

    /** Extra exercise tags implied by a managed condition / injury. */
    private const CONDITION_TAGS = [
        'osteoporosis' => ['high_impact', 'heavy_axial_load', 'max_effort'],
        'arthritis' => ['high_impact'],
        'hypertension_controlled' => ['max_effort'],
        'diabetes' => ['max_effort'],
        'asthma' => [],
    ];

    private const INJURY_TAGS = [
        'knee' => ['high_impact'],
        'ankle' => ['high_impact'],
        'lower_back' => ['heavy_axial_load'],
        'neck' => ['heavy_axial_load'],
    ];

    /** Livewire / FormRequest rules. Prefix matches the component property, e.g. "answers.". */
    public static function rules(string $prefix = 'answers.'): array
    {
        $rules = [
            "{$prefix}conditions" => ['present', 'array'],
            "{$prefix}conditions.*" => ['string', 'distinct', Rule::in(self::CONDITIONS)],
            "{$prefix}symptoms" => ['present', 'array'],
            "{$prefix}symptoms.*" => ['string', 'distinct', Rule::in(self::SYMPTOMS)],
            "{$prefix}injuries" => ['present', 'array'],
            "{$prefix}injuries.*" => ['string', 'distinct', Rule::in(self::INJURIES)],
        ];
        foreach (self::BOOLEAN_QUESTIONS as $q) {
            $rules["{$prefix}{$q}"] = ['required', 'boolean'];
        }

        return $rules;
    }

    /** @param array<string, mixed> $answers validated input */
    public function assess(array $answers, Profile $profile, ?CarbonImmutable $now = null): SafetyAssessment
    {
        $now ??= CarbonImmutable::now();
        $a = $this->sanitize($answers);
        $age = $profile->age();

        $risk = RiskLevel::Clear;
        $flags = [];
        $tags = [];

        $escalate = static function (RiskLevel $level, string $flag, array $extraTags = []) use (&$risk, &$flags, &$tags): void {
            $risk = $risk->max($level);
            $flags[] = $flag;
            array_push($tags, ...$extraTags);
        };

        // Age
        if ($age < self::MIN_AGE) {
            $escalate(RiskLevel::Referral, 'age.under_minimum');
        } elseif ($age < 18) {
            $escalate(RiskLevel::Caution, 'age.minor', ['heavy_axial_load', 'max_effort']);
        } elseif ($age >= 65) {
            $escalate(RiskLevel::Caution, 'age.65_plus', ['high_impact', 'max_effort']);
        }

        // Red-flag symptoms & conditions → clinician referral
        foreach ($a['symptoms'] as $s) {
            in_array($s, self::REFERRAL_SYMPTOMS, true)
                ? $escalate(RiskLevel::Referral, "symptom.{$s}")
                : $escalate(RiskLevel::Caution, "symptom.{$s}", ['high_impact', 'max_effort']);
        }
        foreach ($a['conditions'] as $c) {
            in_array($c, self::REFERRAL_CONDITIONS, true)
                ? $escalate(RiskLevel::Referral, "condition.{$c}")
                : $escalate(RiskLevel::Caution, "condition.{$c}", self::CONDITION_TAGS[$c] ?? []);
        }
        if ($a['recent_surgery']) {
            $escalate(RiskLevel::Referral, 'recent_surgery');
        }
        if ($a['doctor_advised_no_exercise']) {
            $escalate(RiskLevel::Referral, 'doctor_advised_no_exercise');
        }

        // Caution-level circumstances
        foreach ($a['injuries'] as $i) {
            $escalate(RiskLevel::Caution, "injury.{$i}", [$i, ...(self::INJURY_TAGS[$i] ?? [])]);
        }
        if ($a['pregnant']) {
            $escalate(RiskLevel::Caution, 'pregnant', ['high_impact', 'supine', 'heavy_axial_load', 'max_effort']);
        }
        if ($a['postpartum']) {
            $escalate(RiskLevel::Caution, 'postpartum', ['high_impact', 'heavy_axial_load', 'max_effort']);
        }
        if ($a['takes_medication']) {
            $escalate(RiskLevel::Caution, 'takes_medication', ['max_effort']);
        }
        if ($a['joint_pain_worse_with_activity']) {
            $escalate(RiskLevel::Caution, 'joint_pain', ['high_impact']);
        }

        $isMinor = $age < 18;
        $supplementsRestricted = $isMinor
            || $a['pregnant'] || $a['postpartum'] || $a['takes_medication']
            || $a['conditions'] !== [] || $risk === RiskLevel::Referral;

        return new SafetyAssessment(
            answers: $a,
            risk: $risk,
            flags: array_values(array_unique($flags)),
            contraindications: array_values(array_unique($tags)),
            supplementsRestricted: $supplementsRestricted,
            isMinor: $isMinor,
            expiresAt: $risk === RiskLevel::Clear ? $now->addMonths(6) : $now->addMonths(3),
        );
    }

    /** Whitelist keys & values so stored answers are clean regardless of caller. */
    private function sanitize(array $answers): array
    {
        $pick = static fn (string $key, array $allowed): array => array_values(array_unique(array_intersect(
            array_map('strval', (array) ($answers[$key] ?? [])),
            $allowed,
        )));

        $clean = [
            'conditions' => $pick('conditions', self::CONDITIONS),
            'symptoms' => $pick('symptoms', self::SYMPTOMS),
            'injuries' => $pick('injuries', self::INJURIES),
        ];
        foreach (self::BOOLEAN_QUESTIONS as $q) {
            $clean[$q] = filter_var($answers[$q] ?? false, FILTER_VALIDATE_BOOL);
        }

        return $clean;
    }
}
