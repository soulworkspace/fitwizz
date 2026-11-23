<?php

return [
    'goal_type' => [
        'fat_loss' => 'Fat loss', 'muscle_gain' => 'Muscle gain', 'general_fitness' => 'General fitness',
        'strength' => 'Strength', 'endurance' => 'Endurance', 'maintenance' => 'Maintenance',
    ],
    'goal_status' => ['active' => 'Active', 'paused' => 'Paused', 'achieved' => 'Achieved', 'abandoned' => 'Stopped'],
    'activity_level' => [
        'sedentary' => 'Mostly sitting', 'light' => 'Lightly active', 'moderate' => 'Moderately active',
        'active' => 'Active', 'very_active' => 'Very active',
    ],
    'experience_level' => ['beginner' => 'Beginner', 'intermediate' => 'Intermediate', 'advanced' => 'Advanced'],
    'risk_level' => ['clear' => 'Standard', 'caution' => 'Conservative', 'referral' => 'Clinician review needed'],
    'plan_split' => [
        'full_body' => 'Full body', 'upper_lower' => 'Upper / Lower', 'push_pull_legs' => 'Push / Pull / Legs',
        'hybrid' => 'Upper / Lower + conditioning', 'conditioning' => 'Conditioning focus',
    ],
    'plan_status' => ['draft' => 'Draft', 'active' => 'Active', 'suspended' => 'Paused', 'archived' => 'Archived'],
    'day_type' => ['strength' => 'Strength', 'cardio' => 'Cardio', 'recovery' => 'Recovery', 'rest' => 'Rest'],
    'session_phase' => ['warmup' => 'Warm-up', 'main' => 'Main', 'cardio' => 'Cardio', 'cooldown' => 'Cool-down'],
    'movement_pattern' => [
        'squat' => 'Squat', 'hinge' => 'Hip hinge', 'lunge' => 'Lunge', 'horizontal_push' => 'Horizontal push',
        'vertical_push' => 'Vertical push', 'horizontal_pull' => 'Horizontal pull', 'vertical_pull' => 'Vertical pull',
        'core_anti_extension' => 'Core (stability)', 'core_rotation' => 'Core (anti-rotation)', 'carry' => 'Carry',
        'mobility' => 'Mobility', 'stretch' => 'Stretch', 'cardio' => 'Steady cardio', 'intervals' => 'Intervals',
    ],
    'equipment' => [
        'dumbbell' => 'Dumbbells', 'barbell' => 'Barbell', 'kettlebell' => 'Kettlebell', 'band' => 'Resistance band',
        'bench' => 'Bench / step', 'pullup_bar' => 'Pull-up bar', 'machine' => 'Machines', 'cable' => 'Cable station',
        'bike' => 'Exercise bike', 'treadmill' => 'Treadmill',
    ],
    'training_location' => ['home' => 'Home', 'gym' => 'Gym', 'outdoor' => 'Outdoors'],
    'plan_tier' => ['free' => 'Free', 'premium' => 'Premium', 'coach' => 'Coach / Gym'],
    'reminder_type' => ['water' => 'Water', 'meal' => 'Meal', 'movement' => 'Movement', 'sleep' => 'Sleep', 'workout' => 'Workout'],
    'pr_metric' => [
        'max_weight' => 'Heaviest weight', 'max_reps' => 'Most reps', 'est_one_rep_max' => 'Estimated 1RM',
        'longest_duration' => 'Longest hold',
    ],
];
