<?php

declare(strict_types=1);

namespace App\Services\Ai;

/** Gemini response schemas (OpenAPI subset, upper-case types) for every structured AI call. */
final class CoachSchemas
{
    /** Pages the voice coach may open (keys → route names in CoachActionExecutor::PAGES). */
    public const PAGES = [
        'dashboard', 'plan', 'workout_today', 'progress', 'exercises', 'nutrition', 'body_scan', 'health',
        'assistant', 'coach', 'chat', 'reports', 'reminders', 'settings', 'upgrade', 'learn', 'safety',
    ];

    public static function meal(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'meal_type' => ['type' => 'STRING', 'enum' => ['breakfast', 'lunch', 'dinner', 'snack']],
                'description' => ['type' => 'STRING', 'description' => 'Short description of the whole meal, in the user language'],
                'items' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'name' => ['type' => 'STRING'],
                            'quantity' => ['type' => 'STRING', 'description' => 'e.g. "150 g", "1 cup"'],
                            'calories' => ['type' => 'INTEGER'],
                            'protein_g' => ['type' => 'NUMBER'],
                        ],
                        'required' => ['name', 'calories'],
                    ],
                ],
                'calories' => ['type' => 'INTEGER'],
                'protein_g' => ['type' => 'NUMBER'],
                'carbs_g' => ['type' => 'NUMBER'],
                'fats_g' => ['type' => 'NUMBER'],
                'confidence' => ['type' => 'STRING', 'enum' => ['low', 'medium', 'high']],
            ],
            'required' => ['description', 'calories', 'protein_g', 'carbs_g', 'fats_g'],
        ];
    }

    /** Voice / typed command: transcript + translation + list of actions + spoken reply. */
    public static function voice(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'transcript' => ['type' => 'STRING', 'description' => 'Exact transcription of what the user said (original language/dialect)'],
                'language' => ['type' => 'STRING', 'enum' => ['ar', 'en', 'other']],
                'translation' => ['type' => 'STRING', 'description' => 'Transcript translated to English if Arabic, to Arabic otherwise'],
                'actions' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'type' => ['type' => 'STRING', 'enum' => ['log_meal', 'log_biometrics', 'log_workout', 'navigate_to']],
                            'meal' => self::meal() + ['nullable' => true],
                            'biometrics' => [
                                'type' => 'OBJECT',
                                'nullable' => true,
                                'properties' => [
                                    'water_ml' => ['type' => 'INTEGER', 'description' => 'Water drunk now, in millilitres (2 liters = 2000)'],
                                    'sleep_hours' => ['type' => 'NUMBER'],
                                    'sleep_quality' => ['type' => 'INTEGER', 'description' => '1..5 if mentioned'],
                                    'systolic' => ['type' => 'INTEGER', 'description' => 'mmHg. Algerian "12/8" means 120/80'],
                                    'diastolic' => ['type' => 'INTEGER', 'description' => 'mmHg'],
                                    'pulse' => ['type' => 'INTEGER'],
                                    'weight_kg' => ['type' => 'NUMBER'],
                                ],
                            ],
                            'workout' => [
                                'type' => 'OBJECT',
                                'nullable' => true,
                                'properties' => [
                                    'exercise_name' => ['type' => 'STRING', 'description' => 'In English if possible, e.g. "Goblet squat"'],
                                    'sets' => ['type' => 'INTEGER'],
                                    'reps' => ['type' => 'INTEGER'],
                                    'weight_kg' => ['type' => 'NUMBER'],
                                    'duration_min' => ['type' => 'INTEGER'],
                                    'rpe' => ['type' => 'INTEGER', 'description' => 'Effort 1..10 if mentioned'],
                                    'completed_session' => ['type' => 'BOOLEAN', 'description' => 'User says the whole workout of today is done'],
                                    'notes' => ['type' => 'STRING'],
                                ],
                            ],
                            'navigate' => [
                                'type' => 'OBJECT',
                                'nullable' => true,
                                'properties' => ['page' => ['type' => 'STRING', 'enum' => self::PAGES]],
                                'required' => ['page'],
                            ],
                        ],
                        'required' => ['type'],
                    ],
                ],
                'reply' => ['type' => 'STRING', 'description' => 'Short spoken reply (max 2 sentences) in the user language: confirm what was logged + one smart tip'],
            ],
            'required' => ['transcript', 'language', 'translation', 'actions', 'reply'],
        ];
    }

    /** Meal photo / description analysis. */
    public static function mealAnalysis(): array
    {
        $meal = self::meal();
        $meal['properties']['is_food'] = ['type' => 'BOOLEAN', 'description' => 'false if the photo does not show food'];
        $meal['properties']['advice'] = ['type' => 'STRING', 'description' => 'One or two sentences comparing with the daily target (what is missing: protein, water, vegetables…)'];
        $meal['required'][] = 'is_food';
        $meal['required'][] = 'advice';

        return $meal;
    }

    /** Body scan (front / side / back) with optional comparison to the previous scan. */
    public static function bodyScan(): array
    {
        $list = ['type' => 'ARRAY', 'items' => ['type' => 'STRING']];

        return [
            'type' => 'OBJECT',
            'properties' => [
                'usable' => ['type' => 'BOOLEAN', 'description' => 'false if photos are too dark, cropped, or do not show a person in fitted clothing'],
                'quality_issues' => $list,
                'body_fat_pct_estimate' => ['type' => 'NUMBER', 'description' => 'Visual estimate only'],
                'body_fat_range' => ['type' => 'STRING', 'description' => 'e.g. "18–22%"'],
                'muscle_symmetry' => ['type' => 'STRING'],
                'posture_notes' => ['type' => 'STRING'],
                'strengths' => $list,
                'focus_areas' => $list,
                'changes_vs_previous' => ['type' => 'STRING', 'description' => 'Concrete visible changes vs the previous scan, or "first scan"'],
                'progress_trend' => ['type' => 'STRING', 'enum' => ['first_scan', 'improved', 'stable', 'regressed', 'unclear']],
                'recommended_calories' => ['type' => 'INTEGER', 'description' => 'Adjusted daily kcal target for the user goal'],
                'recommended_protein_g' => ['type' => 'INTEGER'],
                'training_focus' => $list,
                'feedback' => ['type' => 'STRING', 'description' => 'Encouraging 3–5 sentence summary for the user, in the user language'],
            ],
            'required' => ['usable', 'quality_issues', 'feedback', 'progress_trend', 'focus_areas', 'training_focus'],
        ];
    }
}
