<?php

return [
    'intro' => 'أجب بصدق — هذا يحدّد فقط مدى حذر خطتك. إذا انطبق عليك أي شيء، نعدّل الخطة أو نطلب منك استشارة مختص أولاً.',
    'privacy' => 'إجاباتك خاصة، وتُستخدم فقط لضمان سلامة خطتك، ويمكنك تحديثها في أي وقت.',
    'referral_help' => 'يرجى التحدث مع طبيب أو مختص صحي مؤهل قبل البدء. بعد الحصول على الموافقة يمكن تحديث حسابك وبناء خطة محافظة.',

    'gate' => [
        'profile_incomplete' => 'أكمل ملفك الشخصي وهدفك وتفضيلاتك أولاً.',
        'screening_missing' => 'يرجى إكمال فحص السلامة قبل إنشاء الخطة.',
        'screening_expired' => 'فحص السلامة يحتاج إلى تحديث سريع.',
        'referral_required' => 'بناءً على إجاباتك، أُوقفت الخطط التلقائية حتى يؤكد مختص صحي أن التمرين آمن لك.',
    ],

    'questions' => [
        'symptoms' => 'هل لديك حالياً أي من هذه الأعراض؟',
        'conditions' => 'هل أخبرك طبيب بأن لديك أياً مما يلي؟',
        'injuries' => 'هل لديك إصابة أو ألم حالي في هذه المناطق؟',
        'other' => 'هل ينطبق عليك أي مما يلي؟',
        'recent_surgery' => 'عملية جراحية خلال آخر 3 أشهر',
        'doctor_advised_no_exercise' => 'نصحك طبيب بعدم ممارسة الرياضة',
        'pregnant' => 'حامل حالياً',
        'postpartum' => 'ولادة خلال آخر 6 أشهر',
        'takes_medication' => 'تتناول أدوية موصوفة بانتظام',
        'joint_pain_worse_with_activity' => 'ألم مفاصل يزداد مع النشاط',
    ],

    'options' => [
        'symptoms' => [
            'chest_pain' => 'ألم أو ضغط في الصدر', 'fainting' => 'إغماء / فقدان وعي', 'dizziness' => 'دوخة',
            'shortness_of_breath_rest' => 'ضيق تنفّس أثناء الراحة', 'palpitations' => 'خفقان أو نبض غير منتظم',
            'unexplained_weight_loss' => 'فقدان وزن غير مبرّر',
        ],
        'conditions' => [
            'heart_disease' => 'مرض في القلب', 'hypertension_uncontrolled' => 'ضغط دم مرتفع (غير منضبط)',
            'hypertension_controlled' => 'ضغط دم مرتفع (منضبط)', 'diabetes' => 'السكري', 'asthma' => 'الربو',
            'epilepsy' => 'الصرع', 'osteoporosis' => 'هشاشة العظام', 'arthritis' => 'التهاب المفاصل', 'kidney_disease' => 'مرض الكلى',
        ],
        'injuries' => [
            'knee' => 'الركبة', 'lower_back' => 'أسفل الظهر', 'shoulder' => 'الكتف', 'wrist' => 'الرسغ',
            'ankle' => 'الكاحل', 'hip' => 'الورك', 'neck' => 'الرقبة',
        ],
    ],

    'flags' => [
        'age' => [
            'under_minimum' => 'أقل من الحد الأدنى للعمر في المنصة',
            'minor' => 'أقل من 18 سنة: لا جهد أقصى ولا تحميل ثقيل للعمود الفقري',
            '65_plus' => '65 سنة فأكثر: تمارين منخفضة التأثير ودون جهد أقصى',
        ],
        'symptom' => [
            'chest_pain' => 'أُبلغ عن ألم في الصدر', 'fainting' => 'أُبلغ عن إغماء', 'dizziness' => 'أُبلغ عن دوخة',
            'shortness_of_breath_rest' => 'أُبلغ عن ضيق تنفّس أثناء الراحة', 'palpitations' => 'أُبلغ عن خفقان',
            'unexplained_weight_loss' => 'أُبلغ عن فقدان وزن غير مبرّر',
        ],
        'condition' => [
            'heart_disease' => 'مرض في القلب', 'hypertension_uncontrolled' => 'ضغط دم مرتفع غير منضبط',
            'hypertension_controlled' => 'ضغط دم مرتفع منضبط', 'diabetes' => 'السكري', 'asthma' => 'الربو',
            'epilepsy' => 'الصرع', 'osteoporosis' => 'هشاشة العظام', 'arthritis' => 'التهاب المفاصل', 'kidney_disease' => 'مرض الكلى',
        ],
        'injury' => [
            'knee' => 'إصابة/ألم في الركبة', 'lower_back' => 'إصابة/ألم أسفل الظهر', 'shoulder' => 'إصابة/ألم في الكتف',
            'wrist' => 'إصابة/ألم في الرسغ', 'ankle' => 'إصابة/ألم في الكاحل', 'hip' => 'إصابة/ألم في الورك', 'neck' => 'إصابة/ألم في الرقبة',
        ],
        'recent_surgery' => 'عملية جراحية حديثة', 'doctor_advised_no_exercise' => 'نصيحة طبية بعدم التمرين',
        'pregnant' => 'حمل', 'postpartum' => 'فترة ما بعد الولادة', 'takes_medication' => 'أدوية منتظمة',
        'joint_pain' => 'ألم مفاصل مع النشاط',
    ],
];
