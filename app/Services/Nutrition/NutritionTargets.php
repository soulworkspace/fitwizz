<?php

declare(strict_types=1);

namespace App\Services\Nutrition;

use App\Enums\ActivityLevel;
use App\Enums\GoalType;
use App\Models\User;
use App\Models\WaterIntake;
use App\Services\Education\NutritionGuideService;

/**
 * Daily calorie / macro / water targets.
 * Default: Mifflin-St Jeor × activity, adjusted for the goal (cut / bulk / maintain).
 * Overridden by profiles.calorie_target_kcal / protein_target_g when the AI body scan adjusted them.
 * No numbers for minors, pregnancy or medical conditions (same rule as NutritionGuideService).
 */
final class NutritionTargets
{
    public function __construct(private readonly NutritionGuideService $guide) {}

    /** @return array{numeric: bool, goal: string, calories: ?int, protein_g: ?int, carbs_g: ?int, fats_g: ?int, water_ml: int, source: string} */
    public function forUser(User $user): array
    {
        $user->loadMissing(['profile', 'primaryGoal']);
        $guide = $this->guide->forUser($user);
        $goal = $user->primaryGoal?->type ?? GoalType::GeneralFitness;
        $p = $user->profile;
        $water = WaterIntake::dailyGoalFor($user);

        if (! $guide['numeric'] || $p === null || ! $p->weight_kg || ! $p->height_cm || ! $p->birth_date) {
            return ['numeric' => false, 'goal' => $goal->value, 'calories' => null, 'protein_g' => null, 'carbs_g' => null, 'fats_g' => null, 'water_ml' => $water, 'source' => 'none'];
        }

        $kg = (float) $p->weight_kg;
        $bmr = 10 * $kg + 6.25 * $p->height_cm - 5 * $p->age() + ($p->sex === 'female' ? -161 : 5);
        $factor = match ($p->activity_level) {
            ActivityLevel::Sedentary => 1.2,
            ActivityLevel::Light => 1.375,
            ActivityLevel::Moderate => 1.55,
            ActivityLevel::Active => 1.725,
            ActivityLevel::VeryActive => 1.9,
            default => 1.375,
        };
        $tdee = $bmr * $factor;
        $calories = (int) round(match ($goal) {
            GoalType::FatLoss => $tdee * 0.82,
            GoalType::MuscleGain => $tdee + 300,
            GoalType::Strength => $tdee + 150,
            default => $tdee,
        } / 10) * 10;
        $protein = (int) round(($guide['protein_g'][0] + $guide['protein_g'][1]) / 2);
        $source = 'formula';

        if ($p->calorie_target_kcal) {
            $calories = (int) $p->calorie_target_kcal;
            $protein = (int) ($p->protein_target_g ?: $protein);
            $source = 'ai_body_scan';
        }

        $calories = max(1200, min(4500, $calories));
        $fats = (int) round($calories * 0.27 / 9);
        $carbs = max(0, (int) round(($calories - $protein * 4 - $fats * 9) / 4));

        return ['numeric' => true, 'goal' => $goal->value, 'calories' => $calories, 'protein_g' => $protein, 'carbs_g' => $carbs, 'fats_g' => $fats, 'water_ml' => $water, 'source' => $source];
    }

    /** @return array{calories: int, protein_g: float, carbs_g: float, fats_g: float, water_ml: int, meals: int} */
    public function consumedOn(User $user, string $date): array
    {
        $meals = $user->mealLogs()->onDay($date)->get(['calories', 'protein_g', 'carbs_g', 'fats_g']);

        return [
            'calories' => (int) $meals->sum('calories'),
            'protein_g' => round((float) $meals->sum('protein_g'), 1),
            'carbs_g' => round((float) $meals->sum('carbs_g'), 1),
            'fats_g' => round((float) $meals->sum('fats_g'), 1),
            'water_ml' => (int) $user->waterIntakes()->whereDate('consumed_on', $date)->sum('amount_ml'),
            'meals' => $meals->count(),
        ];
    }
}
