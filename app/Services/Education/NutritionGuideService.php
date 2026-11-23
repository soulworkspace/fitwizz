<?php

declare(strict_types=1);

namespace App\Services\Education;

use App\Enums\GoalType;
use App\Models\User;

/**
 * Flexible, non-medical framework: ranges and habits, never meal prescriptions or calorie targets.
 * Numeric ranges are withheld when a clinician should individualise them.
 */
final class NutritionGuideService
{
    /**
     * @return array{numeric: bool, protein_g: ?array{0: int, 1: int}, water_ml: ?array{0: int, 1: int},
     *               training_extra_ml: array{0: int, 1: int}, goal: string, diet_type: string, budget: string,
     *               allergies: list<string>, avoided_foods: list<string>, restricted_reasons: list<string>}
     */
    public function forUser(User $user): array
    {
        $user->loadMissing(['profile', 'preference', 'primaryGoal', 'latestScreening']);
        $profile = $user->profile;
        $answers = $user->latestScreening?->answers ?? [];
        $goal = $user->primaryGoal?->type ?? GoalType::GeneralFitness;

        $reasons = array_values(array_filter([
            $profile?->isMinor() ? 'minor' : null,
            ($answers['pregnant'] ?? false) || ($answers['postpartum'] ?? false) ? 'pregnancy' : null,
            ($answers['conditions'] ?? []) !== [] ? 'medical_condition' : null,
            $profile === null ? 'no_profile' : null,
        ]));
        $numeric = $reasons === [];

        [$pMin, $pMax] = match ($goal) {
            GoalType::MuscleGain, GoalType::Strength => [1.6, 2.2],
            GoalType::FatLoss => [1.6, 2.0],
            default => [1.2, 1.6],
        };
        $kg = (float) ($profile?->weight_kg ?? 0);

        return [
            'numeric' => $numeric,
            'protein_g' => $numeric ? [(int) round($kg * $pMin), (int) round($kg * $pMax)] : null,
            'water_ml' => $numeric ? [(int) (round($kg * 30 / 100) * 100), (int) (round($kg * 35 / 100) * 100)] : null,
            'training_extra_ml' => [400, 800],
            'goal' => $goal->value,
            'diet_type' => $user->preference?->diet_type ?? 'omnivore',
            'budget' => $user->preference?->budget ?? 'medium',
            'allergies' => array_values($user->preference?->allergies ?? []),
            'avoided_foods' => array_values($user->preference?->avoided_foods ?? []),
            'restricted_reasons' => $reasons,
        ];
    }
}
