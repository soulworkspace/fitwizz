<?php

return [
    'updated' => 'Last updated: :date',

    'help' => [
        'title' => 'Help center',
        'intro' => 'Quick answers about plans, safety, reports and coach access.',
        'sections' => [
            ['title' => 'How is my plan built?', 'body' => 'From your profile, goal, training days, session length, equipment and safety check. Strength days are spread out, each session has a warm-up, main block and cool-down, and every main exercise has an alternative.'],
            ['title' => 'Why was my plan paused?', 'body' => 'Some answers in the safety check (for example chest pain or fainting) need a clinician\'s confirmation first. An administrator records that clearance, after which a conservative plan can be built.'],
            ['title' => 'When should I rebuild my plan?', 'body' => 'On your review date (every 4–6 weeks) or after changing your profile, equipment or schedule. Free accounts can rebuild once a week.'],
            ['title' => 'How do I export a PDF?', 'body' => 'Open Reports, choose Arabic or English and generate. Each report is dated and keeps the data used to create it.'],
            ['title' => 'How do I share with my coach?', 'body' => 'Settings → Coach access: enter your coach\'s email and choose what to share. You can revoke at any time.'],
        ],
    ],

    'safety' => [
        'title' => 'Exercise safety',
        'intro' => 'FITWISE provides general fitness education. It does not diagnose, treat or replace a health professional.',
        'sections' => [
            ['title' => 'Stop and seek medical help if you feel', 'body' => [], 'list' => [
                'Chest pain, pressure or tightness', 'Fainting, severe dizziness or confusion',
                'Shortness of breath that does not settle with rest', 'Sharp, stabbing or joint pain, or pain that worsens',
                'Swelling, numbness or tingling in a limb',
            ]],
            ['title' => 'Check with a clinician before starting if', 'body' => [], 'list' => [
                'You have a heart, lung, kidney or metabolic condition', 'You are pregnant or recently gave birth',
                'You had surgery recently or a doctor advised you not to exercise', 'You take regular medication',
                'You are under 18 (guardian and clinician guidance recommended)',
            ]],
            ['title' => 'Train sensibly', 'body' => [
                'Warm up every session, progress gradually, leave reps in reserve and keep at least one full rest day per week. Mild muscle soreness is normal; joint pain is not.',
            ]],
            ['title' => 'Supplements', 'body' => [
                'FITWISE never recommends or doses supplements. Information about creatine, whey and pre-workout is educational only. Talk to a doctor or pharmacist first — especially if you are under 18, pregnant, have a medical condition or take medication.',
            ]],
        ],
    ],

    'terms' => [
        'title' => 'Terms of use',
        'intro' => 'By using FITWISE you agree to these terms.',
        'sections' => [
            ['title' => 'Educational service', 'body' => 'Plans, timelines and nutrition ranges are general guidance, not medical advice or guaranteed results. You are responsible for training within your limits.'],
            ['title' => 'Accurate information', 'body' => 'Answer the safety check honestly and update it when your health changes. Plans depend on it.'],
            ['title' => 'Accounts', 'body' => 'One account per person, one role per account (member, coach or administrator). Coach accounts are activated after review.'],
            ['title' => 'Coach access', 'body' => 'Coaches only see what a member explicitly shares and must not use it for any other purpose. Members can revoke access at any time.'],
            ['title' => 'Plans & limits', 'body' => 'Free and Premium features may differ (for example rebuild frequency). We may update features and these terms with notice in the app.'],
        ],
    ],

    'privacy' => [
        'title' => 'Privacy',
        'intro' => 'Your health data is sensitive. Here is how FITWISE treats it.',
        'sections' => [
            ['title' => 'What we store', 'body' => 'Account details, profile (age, height, weight, experience, equipment), goals, safety answers, preferences, plans, workout logs, optional measurements, reminders and generated reports.'],
            ['title' => 'Why', 'body' => 'Only to build safe plans, show your progress and produce your reports. We do not sell your data.'],
            ['title' => 'Who can see it', 'body' => 'You; administrators for safety review and support; and coaches only for the scopes you grant and only until you revoke them.'],
            ['title' => 'Your control', 'body' => 'You can update your profile and safety answers, delete workouts, measurements and reports, revoke coach access, and ask an administrator to delete your account.'],
        ],
    ],
];
