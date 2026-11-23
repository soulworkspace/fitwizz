<?php

return [
    'goal_type' => [
        'fat_loss' => 'خسارة الدهون', 'muscle_gain' => 'بناء العضلات', 'general_fitness' => 'لياقة عامة',
        'strength' => 'القوة', 'endurance' => 'التحمّل', 'maintenance' => 'المحافظة',
    ],
    'goal_status' => ['active' => 'نشط', 'paused' => 'متوقف مؤقتاً', 'achieved' => 'تحقّق', 'abandoned' => 'متوقف'],
    'activity_level' => [
        'sedentary' => 'جلوس معظم الوقت', 'light' => 'نشاط خفيف', 'moderate' => 'نشاط متوسط',
        'active' => 'نشيط', 'very_active' => 'نشيط جداً',
    ],
    'experience_level' => ['beginner' => 'مبتدئ', 'intermediate' => 'متوسط', 'advanced' => 'متقدّم'],
    'risk_level' => ['clear' => 'قياسي', 'caution' => 'محافظ', 'referral' => 'يحتاج مراجعة طبية'],
    'plan_split' => [
        'full_body' => 'الجسم كامل', 'upper_lower' => 'علوي / سفلي', 'push_pull_legs' => 'دفع / سحب / أرجل',
        'hybrid' => 'علوي / سفلي + لياقة', 'conditioning' => 'تركيز على اللياقة',
    ],
    'plan_status' => ['draft' => 'مسودة', 'active' => 'نشطة', 'suspended' => 'موقوفة مؤقتاً', 'archived' => 'مؤرشفة'],
    'day_type' => ['strength' => 'قوة', 'cardio' => 'كارديو', 'recovery' => 'تعافٍ', 'rest' => 'راحة'],
    'session_phase' => ['warmup' => 'الإحماء', 'main' => 'الأساسي', 'cardio' => 'الكارديو', 'cooldown' => 'التهدئة'],
    'movement_pattern' => [
        'squat' => 'القرفصاء', 'hinge' => 'انحناء الورك', 'lunge' => 'الطعن', 'horizontal_push' => 'دفع أفقي',
        'vertical_push' => 'دفع عمودي', 'horizontal_pull' => 'سحب أفقي', 'vertical_pull' => 'سحب عمودي',
        'core_anti_extension' => 'الجذع (ثبات)', 'core_rotation' => 'الجذع (مقاومة الدوران)', 'carry' => 'الحمل',
        'mobility' => 'الحركية', 'stretch' => 'التمدد', 'cardio' => 'كارديو ثابت', 'intervals' => 'تمارين متقطعة',
    ],
    'equipment' => [
        'dumbbell' => 'دمبلز', 'barbell' => 'بار', 'kettlebell' => 'كيتل بيل', 'band' => 'حبل مطاطي',
        'bench' => 'مقعد / درجة', 'pullup_bar' => 'عقلة', 'machine' => 'أجهزة', 'cable' => 'جهاز كابل',
        'bike' => 'دراجة تمارين', 'treadmill' => 'جهاز المشي',
    ],
    'training_location' => ['home' => 'المنزل', 'gym' => 'النادي', 'outdoor' => 'في الخارج'],
    'plan_tier' => ['free' => 'مجاني', 'premium' => 'مميز', 'coach' => 'مدرّب / نادٍ'],
    'reminder_type' => ['water' => 'الماء', 'meal' => 'الوجبة', 'movement' => 'الحركة', 'sleep' => 'النوم', 'workout' => 'التمرين'],
    'pr_metric' => [
        'max_weight' => 'أثقل وزن', 'max_reps' => 'أكثر تكرارات', 'est_one_rep_max' => 'أقصى تكرار تقديري',
        'longest_duration' => 'أطول ثبات',
    ],
];
