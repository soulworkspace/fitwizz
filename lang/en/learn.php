<?php

return [
    'recovery' => [
        'rest' => ['title' => 'Rest days', 'body' => 'Muscles adapt between sessions, not during them. Keep at least one full rest day per week and avoid training the same muscles hard on consecutive days.'],
        'sleep' => ['title' => 'Sleep', 'body' => 'Most adults need 7–9 hours. Regular sleep times, a dark cool room and less screen time before bed improve recovery, appetite control and mood.'],
        'mobility' => ['title' => 'Mobility', 'body' => '10 minutes of gentle movement on rest days — walking, cat-cow, hip and shoulder circles — keeps joints comfortable and reduces stiffness.'],
        'deload' => ['title' => 'Easier weeks', 'body' => 'Every 4–6 weeks, or when you feel run-down, reduce sets by about a third for one week. Progress continues afterwards.'],
    ],
    'red_flags' => [
        'title' => 'Stop and seek medical help if you notice:',
        'items' => [
            'Chest pain, pressure or tightness',
            'Fainting, severe dizziness or confusion',
            'Shortness of breath that does not settle with rest',
            'Sharp, stabbing or joint pain, or pain that worsens over days',
            'Swelling, numbness or tingling in a limb',
        ],
    ],
    'nutrition' => [
        'restricted' => 'Because of :reasons, we don\'t show number targets. A doctor or registered dietitian can personalise them; the general habits below still apply.',
        'plate' => [
            'title' => 'Balanced plate (flexible)',
            'items' => [
                'Half the plate: vegetables and fruit',
                'A quarter: protein (eggs, chicken, fish, legumes, dairy)',
                'A quarter: whole carbs (bread, rice, couscous, potatoes, oats)',
                'A little healthy fat (olive oil, nuts) and water with meals',
            ],
        ],
        'protein' => [
            'title' => 'Protein',
            'per_day' => 'estimated daily range, spread over 3–4 meals',
            'body' => 'Include a protein source at each meal. Legumes, eggs and dairy are budget-friendly options.',
        ],
        'goal_focus' => 'For your goal',
        'focus' => [
            'fat_loss' => 'A small, steady eating reduction beats strict diets. Keep protein high, fill up on vegetables and avoid liquid calories.',
            'muscle_gain' => 'Eat regularly and slightly more than usual, with protein at each meal and carbs around training.',
            'general_fitness' => 'Regular meals, more whole foods, fewer ultra-processed snacks.',
            'strength' => 'Fuel training with carbs and protein; don\'t train on an empty stomach if it drains you.',
            'endurance' => 'Carbohydrates fuel longer sessions; drink before you\'re thirsty.',
            'maintenance' => 'Keep the habits that work; small consistent choices matter most.',
        ],
        'your_prefs' => 'Your preferences',
        'budget' => [
            'low' => 'Budget tip: lentils, chickpeas, eggs, oats, seasonal vegetables and canned sardines give great nutrition per dinar.',
            'medium' => 'Mix fresh and frozen produce, buy protein in bulk and cook in batches.',
            'high' => 'Variety is the goal: rotate fish, lean meats, legumes and colourful vegetables.',
        ],
        'disclaimer' => 'General, non-medical guidance. Not suitable for managing diabetes, kidney disease, eating disorders or pregnancy nutrition.',
    ],
    'hydration' => [
        'daily' => 'Daily fluids',
        'body' => 'Estimated range from your weight. Needs rise in heat; pale-yellow urine is a simple check.',
        'training' => 'During training',
        'training_body' => 'Sip regularly during sessions, more in hot weather. For sessions over 60 minutes in heat, consider fluids with electrolytes.',
        'tip' => 'Set a water reminder to build the habit.',
    ],
];
