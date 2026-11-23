<?php

return [
    'intro' => 'Answer honestly — this only decides how cautious your plan is. If anything applies, we adapt or ask you to check with a clinician first.',
    'privacy' => 'Your answers are private, used only to keep your plan safe, and can be updated at any time.',
    'referral_help' => 'Please speak with a doctor or qualified health professional before starting. Once cleared, your account can be updated and a conservative plan will be built.',

    'gate' => [
        'profile_incomplete' => 'Complete your profile, goal and preferences first.',
        'screening_missing' => 'Please complete the safety check before we build a plan.',
        'screening_expired' => 'Your safety check needs a quick update.',
        'referral_required' => 'Based on your answers, automatic plans are paused until a clinician confirms exercise is safe for you.',
    ],

    'questions' => [
        'symptoms' => 'Do you currently have any of these symptoms?',
        'conditions' => 'Has a doctor told you that you have any of these?',
        'injuries' => 'Any current injury or pain in these areas?',
        'other' => 'Does any of the following apply to you?',
        'recent_surgery' => 'Surgery in the last 3 months',
        'doctor_advised_no_exercise' => 'A doctor advised you not to exercise',
        'pregnant' => 'Currently pregnant',
        'postpartum' => 'Gave birth in the last 6 months',
        'takes_medication' => 'Taking regular prescription medication',
        'joint_pain_worse_with_activity' => 'Joint pain that gets worse with activity',
    ],

    'options' => [
        'symptoms' => [
            'chest_pain' => 'Chest pain or pressure', 'fainting' => 'Fainting / blackouts', 'dizziness' => 'Dizziness',
            'shortness_of_breath_rest' => 'Short of breath at rest', 'palpitations' => 'Irregular or racing heartbeat',
            'unexplained_weight_loss' => 'Unexplained weight loss',
        ],
        'conditions' => [
            'heart_disease' => 'Heart disease', 'hypertension_uncontrolled' => 'High blood pressure (not controlled)',
            'hypertension_controlled' => 'High blood pressure (controlled)', 'diabetes' => 'Diabetes', 'asthma' => 'Asthma',
            'epilepsy' => 'Epilepsy', 'osteoporosis' => 'Osteoporosis', 'arthritis' => 'Arthritis', 'kidney_disease' => 'Kidney disease',
        ],
        'injuries' => [
            'knee' => 'Knee', 'lower_back' => 'Lower back', 'shoulder' => 'Shoulder', 'wrist' => 'Wrist',
            'ankle' => 'Ankle', 'hip' => 'Hip', 'neck' => 'Neck',
        ],
    ],

    'flags' => [
        'age' => [
            'under_minimum' => 'Under the minimum age for this platform',
            'minor' => 'Under 18: no maximal efforts or heavy spinal loading',
            '65_plus' => '65+: low-impact, no maximal efforts',
        ],
        'symptom' => [
            'chest_pain' => 'Chest pain reported', 'fainting' => 'Fainting reported', 'dizziness' => 'Dizziness reported',
            'shortness_of_breath_rest' => 'Breathlessness at rest reported', 'palpitations' => 'Palpitations reported',
            'unexplained_weight_loss' => 'Unexplained weight loss reported',
        ],
        'condition' => [
            'heart_disease' => 'Heart disease', 'hypertension_uncontrolled' => 'Uncontrolled high blood pressure',
            'hypertension_controlled' => 'Controlled high blood pressure', 'diabetes' => 'Diabetes', 'asthma' => 'Asthma',
            'epilepsy' => 'Epilepsy', 'osteoporosis' => 'Osteoporosis', 'arthritis' => 'Arthritis', 'kidney_disease' => 'Kidney disease',
        ],
        'injury' => [
            'knee' => 'Knee injury/pain', 'lower_back' => 'Lower-back injury/pain', 'shoulder' => 'Shoulder injury/pain',
            'wrist' => 'Wrist injury/pain', 'ankle' => 'Ankle injury/pain', 'hip' => 'Hip injury/pain', 'neck' => 'Neck injury/pain',
        ],
        'recent_surgery' => 'Recent surgery', 'doctor_advised_no_exercise' => 'Doctor advised against exercise',
        'pregnant' => 'Pregnancy', 'postpartum' => 'Postpartum', 'takes_medication' => 'Regular medication',
        'joint_pain' => 'Joint pain with activity',
    ],
];
