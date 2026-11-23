<?php

return [
    'disclaimer' => 'FITWIZZ provides general fitness education, not medical advice. Stop exercising and seek medical help if you feel chest pain, faintness or unusual shortness of breath.',

    'nav' => [
        'dashboard' => 'Home', 'plan' => 'My plan', 'progress' => 'Progress', 'exercises' => 'Exercises',
        'learn' => 'Learn', 'reminders' => 'Reminders', 'reports' => 'Reports', 'safety' => 'Safety check',
        'settings' => 'Settings', 'more' => 'More', 'coach' => 'My coach',
    ],

    'auth' => [
        'email_or_phone' => 'Email or phone', 'phone' => 'Phone number', 'email_optional' => 'Email (optional)',
        'failed' => 'These credentials do not match our records.',
        'throttle' => 'Too many attempts. Try again in :seconds seconds.',
        'inactive' => 'This account is inactive. Please contact the administrator.',
        'coach_pending' => 'Your coach account is awaiting review or is inactive.',
        'use_your_portal' => 'Please use the login portal for your account type.',
        'no_portal' => 'This account has no access to this portal.',
        'too_many_signups' => 'Too many sign-ups from this connection. Please try again later.',
        'login' => 'Log in', 'register' => 'Create account', 'logout' => 'Log out',
        'welcome_back' => 'Welcome back', 'login_subtitle' => 'Log in to continue your plan.',
        'email' => 'Email', 'password' => 'Password', 'remember' => 'Remember me',
        'no_account' => 'No account yet?', 'have_account' => 'Already have an account?',
        'create_account' => 'Create your account', 'register_subtitle' => 'Free starter plan in under 3 minutes.',
        'name' => 'Name', 'password_hint' => 'At least 8 characters with letters and numbers.',
        'password_confirm' => 'Confirm password',
        'accept_terms' => 'I understand FITWIZZ is educational and not a substitute for medical advice.',
    ],

    'actions' => [
        'close' => 'Close', 'back' => 'Back', 'next' => 'Next', 'save' => 'Save', 'delete' => 'Delete',
        'confirm_delete' => 'Delete this item? This cannot be undone.', 'choose' => 'Choose…',
    ],

    'errors' => [
        'busy' => 'A plan is already being generated. Please wait a moment.',
        'generic' => 'Something went wrong. Please try again.',
        'check_form' => 'Please check the highlighted answers.',
    ],

    'onboarding' => [
        'title' => 'Set up your plan', 'subtitle' => 'Four short steps. You can change everything later.',
        'progress' => 'Setup progress', 'finish' => 'Build my plan', 'building' => 'Building…',
        'steps' => ['profile' => 'Profile', 'goal' => 'Goal', 'preferences' => 'Preferences', 'safety' => 'Safety'],
        'hints' => [
            'profile' => 'Used to size your plan and pick exercises you can do.',
            'goal' => 'Pick your main focus for the next few weeks.',
            'preferences' => 'When and how long you can train, plus food preferences.',
            'safety' => 'A short health screen so we never suggest something risky.',
        ],
    ],

    'profile' => [
        'birth_date' => 'Date of birth', 'sex' => 'Sex', 'prefer_not' => 'Prefer not to say',
        'male' => 'Male', 'female' => 'Female', 'height_cm' => 'Height (cm)', 'weight_kg' => 'Weight (kg)',
        'activity_level' => 'Daily activity', 'experience_level' => 'Training experience',
        'training_location' => 'Where you train', 'timezone' => 'Time zone', 'equipment' => 'Equipment you have',
        'equipment_hint' => 'Leave empty for bodyweight-only training.',
        'gym_equipment_note' => 'Gym selected: we assume standard gym equipment is available.',
        'bodyweight_only' => 'Bodyweight only', 'age' => 'Age', 'bmi' => 'BMI',
    ],

    'goals' => [
        'fat_loss' => 'Lose fat while keeping muscle, with sustainable habits.',
        'muscle_gain' => 'Build muscle with progressive strength training.',
        'general_fitness' => 'Feel fitter, move better, build a routine.',
        'strength' => 'Get stronger on the main movement patterns.',
        'endurance' => 'Improve stamina and cardio fitness.',
        'maintenance' => 'Keep your current fitness with less time.',
    ],

    'prefs' => [
        'training_days' => 'Training days', 'training_days_hint' => 'Strength days are spread out automatically; others get cardio or mobility.',
        'session_minutes' => 'Session length', 'diet_type' => 'Diet', 'budget' => 'Food budget',
        'allergies' => 'Allergies', 'avoided_foods' => 'Foods you avoid',
        'list_hint' => 'Separate items with commas.', 'minutes' => ':n min',
    ],
    'diets' => ['omnivore' => 'Everything', 'vegetarian' => 'Vegetarian', 'vegan' => 'Vegan', 'pescatarian' => 'Pescatarian'],
    'budgets' => ['low' => 'Tight', 'medium' => 'Moderate', 'high' => 'Flexible'],

    'days' => [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'],
    'days_short' => [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'],

    'dashboard' => [
        'hello' => 'Hi, :name', 'today' => 'Today', 'no_session' => 'Nothing scheduled today.',
        'rest_text' => 'Rest day: walk, stretch lightly and sleep well. Recovery is part of the plan.',
        'done_today' => 'Logged today', 'start' => 'Start & log', 'full_plan' => 'Full week',
        'reminders' => 'Reminders', 'mark_all' => 'Mark all read', 'mark_read' => 'Mark as read',
        'no_reminders' => 'No new reminders.',
    ],

    'plan' => [
        'generated' => 'Your plan is ready.', 'none' => 'No plan yet', 'none_hint' => 'Build a balanced starter plan from your profile.',
        'create' => 'Build my plan', 'regenerate' => 'Rebuild plan',
        'regenerate_confirm' => 'Rebuild your plan from your current profile? The current plan will be archived.',
        'review_due' => 'Your review date has arrived — rebuild the plan to progress.',
        'week_structure' => 'Per week', 'structure' => ':s strength · :c cardio',
        'safety_level' => 'Safety level', 'timeline' => 'Realistic timeline',
        'timeline_range' => ':min–:max weeks', 'review_on' => 'Next review', 'starts_on' => 'Starts',
        'review_every' => 'review every :weeks weeks',
        'timeline_note' => 'Ranges, not promises: results depend on consistency, sleep, nutrition and genetics. We review your plan every :weeks weeks.',
        'skipped' => 'No safe option with your equipment for: :list. Those slots were left out.',
        'safety_reminder' => 'Stop any exercise that causes sharp pain. Mild muscle soreness is normal; joint pain is not.',
        'rest' => 'rest :secs s', 'show_substitute' => 'Show alternative', 'show_original' => 'Show original',
    ],

    'focus' => [
        'full_body_a' => 'Full body A', 'full_body_b' => 'Full body B', 'upper' => 'Upper body', 'lower' => 'Lower body',
        'push' => 'Push', 'pull' => 'Pull', 'legs' => 'Legs', 'core_conditioning' => 'Core & conditioning',
        'intervals' => 'Intervals', 'steady' => 'Steady cardio', 'mobility' => 'Mobility',
    ],

    'intensity' => [
        'rir_2' => '2 reps in reserve', 'rir_3' => '3 reps in reserve', 'zone_2' => 'Easy (can talk)',
        'rpe_7_intervals' => 'Hard intervals', 'easy' => 'Easy',
    ],

    'muscles' => [
        'quads' => 'Quads', 'glutes' => 'Glutes', 'hamstrings' => 'Hamstrings', 'back' => 'Back', 'chest' => 'Chest',
        'triceps' => 'Triceps', 'shoulders' => 'Shoulders', 'upper_back' => 'Upper back', 'lats' => 'Lats',
        'biceps' => 'Biceps', 'core' => 'Core', 'obliques' => 'Obliques', 'grip' => 'Grip', 'traps' => 'Traps',
        'spine' => 'Spine', 'hips' => 'Hips', 'thoracic' => 'Upper spine', 'hip_flexors' => 'Hip flexors',
        'calves' => 'Calves', 'full_body' => 'Full body', 'legs' => 'Legs',
    ],

    'tags' => [
        'knee' => 'knee issues', 'lower_back' => 'lower-back issues', 'shoulder' => 'shoulder issues',
        'wrist' => 'wrist issues', 'ankle' => 'ankle issues', 'hip' => 'hip issues', 'neck' => 'neck issues',
        'high_impact' => 'impact restrictions', 'heavy_axial_load' => 'spinal loading limits',
        'supine' => 'lying on your back not advised', 'max_effort' => 'maximal efforts not advised',
    ],

    'workout' => [
        'title' => 'Log workout', 'log' => 'Log', 'hint' => 'Fill in what you actually did. Empty sets are ignored.',
        'target' => 'Target', 'swap' => 'Swap', 'seconds' => 'Seconds', 'reps' => 'Reps', 'weight' => 'kg',
        'add_set' => 'Add set', 'remove_set' => 'Remove set', 'session' => 'Session',
        'duration_min' => 'Duration (min)', 'rpe' => 'Session effort (RPE)', 'rpe_placeholder' => 'How hard was it?',
        'pain_reported' => 'I felt pain (not normal muscle burn)',
        'pain_warning' => 'Pain is a signal to stop. Avoid the painful movement next time and use the alternative. If you had chest pain, dizziness, fainting, or pain that persists or worsens, seek medical advice before training again.',
        'pain_location' => 'Where?', 'notes' => 'Notes', 'save' => 'Save workout', 'saved' => 'Workout saved. Nice work!',
        'saved_with_prs' => '{1} Workout saved — :count new personal record!|[2,*] Workout saved — :count new personal records!',
    ],

    'rpe' => [
        1 => 'very easy', 2 => 'easy', 3 => 'light', 4 => 'moderate', 5 => 'somewhat hard',
        6 => 'hard', 7 => 'quite hard', 8 => 'very hard', 9 => 'near max', 10 => 'max',
    ],

    'pain' => [
        'knee' => 'Knee', 'lower_back' => 'Lower back', 'shoulder' => 'Shoulder', 'wrist' => 'Wrist', 'ankle' => 'Ankle',
        'hip' => 'Hip', 'neck' => 'Neck', 'chest' => 'Chest', 'other' => 'Other',
    ],

    'progress' => [
        'subtitle' => 'History, personal records and optional measurements.',
        'consistency' => 'Consistency', 'consistency_hint' => 'Sessions per week, last 8 weeks.',
        'streak_weeks' => 'week streak', 'last_28' => 'last 28 days', 'total' => 'all sessions',
        'weekly_chart' => 'Sessions per week', 'planned_per_week' => 'Your plan has :n sessions per week.',
        'records' => 'Personal records', 'no_records' => 'Log sets with reps or weight to see records.',
        'measurements' => 'Measurements', 'measurements_hint' => 'Optional — track what helps you.',
        'date' => 'Date', 'waist_cm' => 'Waist (cm)', 'hip_cm' => 'Hips (cm)', 'body_fat_pct' => 'Body fat %',
        'measurement_saved' => 'Measurement saved.', 'history' => 'History',
        'sets_count' => '{0} no sets|{1} :count set|[2,*] :count sets',
        'pain' => 'Pain', 'no_history' => 'No workouts yet',
        'no_history_hint' => 'Open today\'s session from your plan and log it.', 'log_deleted' => 'Workout deleted.',
    ],

    'units' => ['reps' => 'reps', 'sec' => 's', 'kg' => 'kg'],

    'library' => [
        'subtitle' => 'Every exercise with target muscles, equipment, level and coaching cues.',
        'search' => 'Search exercises…', 'all_patterns' => 'All movements', 'all_levels' => 'All levels',
        'all_equipment' => 'All equipment', 'empty' => 'No exercises match these filters.', 'clear' => 'Clear filters',
        'low_impact' => 'Low impact', 'details' => 'Details', 'hide' => 'Hide', 'default_dose' => 'Default',
        'caution_if' => 'Not suggested with',
    ],

    'learn' => [
        'subtitle' => 'Recovery, nutrition, hydration and supplement education.',
        'tabs' => ['recovery' => 'Recovery', 'nutrition' => 'Nutrition', 'hydration' => 'Hydration', 'supplements' => 'Supplements'],
    ],

    'reminders' => [
        'subtitle' => 'Gentle nudges for water, meals, movement, sleep and workouts.',
        'new' => 'New reminder', 'type' => 'Type', 'time' => 'Time', 'days' => 'Days', 'add' => 'Add reminder',
        'list' => 'Your reminders', 'delivery_note' => 'Shown in the app at your local time.',
        'every_day' => 'Every day', 'toggle' => 'Turn on/off', 'empty' => 'No reminders yet.',
        'limit' => 'You can have up to :max reminders.', 'added' => 'Reminder added.', 'manage' => 'Manage reminders',
    ],
    'reminder_text' => [
        'water' => 'Time for a glass of water 💧', 'meal' => 'Meal time — include some protein and vegetables.',
        'movement' => 'Stand up and move for a couple of minutes.', 'sleep' => 'Start winding down for good sleep.',
        'workout' => 'Your workout is waiting. Even a short session counts!',
    ],

    'reports' => [
        'pdf_missing' => 'PDF engine unavailable. Run: composer require spatie/browsershot && npm install puppeteer (needs Node.js + Chrome).', 
        'subtitle' => 'Dated PDF reports you can save or share with a coach or clinician.',
        'new' => 'New report', 'language' => 'Language', 'generate' => 'Generate PDF', 'generating' => 'Generating…',
        'contents' => 'Includes profile, goal, safety baseline, weekly plan, cardio, nutrition & hydration, supplement education, recovery, workout log and review date.',
        'history' => 'Previous reports', 'empty' => 'No reports yet.', 'generated' => 'Report ready.',
        'deleted' => 'Report deleted.', 'no_plan' => 'Build a plan before exporting a report.', 'export_pdf' => 'Export PDF',
    ],

    'safety' => [
        'subtitle' => 'Update your health screen whenever something changes.',
        'current' => 'Current status', 'screened_on' => 'Screened', 'expires_on' => 'valid until',
        'cleared' => 'Cleared by clinician', 'update' => 'Update answers', 'saved' => 'Safety check saved.',
        'plan_suspended' => 'Your plan was paused after the new safety check. Rebuild it to get a safer version.',
        'rescreen_now' => 'Update safety check',
    ],

    'settings' => [
        'subtitle' => 'Profile, goal and preferences.', 'account' => 'Account',
        'saved_regenerate' => 'Saved. Rebuild your plan from "My plan" to apply the changes.',
    ],

    'report' => [
        'title' => 'Personal fitness report', 'generated_at' => 'Generated', 'review_date' => 'Review date',
        'goal' => 'Goal', 'no_flags' => 'No safety flags reported.',
        'cardio_note' => 'Easy cardio: you should be able to talk. Intervals: hard but controlled, never all-out.',
        'review_text' => 'Review this plan on :date: log consistency, how sessions felt and any pain, then rebuild the plan to progress safely.',
        'sections' => [
            'profile' => 'Profile & goal', 'safety' => 'Safety baseline', 'plan' => 'Weekly plan', 'cardio' => 'Cardio',
            'nutrition' => 'Nutrition & hydration', 'supplements' => 'Supplement education', 'recovery' => 'Recovery',
            'log' => 'Workout log & progress', 'review' => 'Next review',
        ],
        'cols' => [
            'phase' => 'Phase', 'exercise' => 'Exercise', 'dose' => 'Sets × reps', 'rest' => 'Rest', 'intensity' => 'Effort',
            'substitute' => 'Alternative', 'day' => 'Day', 'focus' => 'Session', 'sets' => 'Sets', 'metric' => 'Record', 'value' => 'Value',
        ],
    ],
    'coach' => [
        'portal' => 'Coach / gym portal', 'login' => 'Coach login', 'login_subtitle' => 'See the progress of members who shared it with you.',
        'register' => 'Become a FITWIZZ coach', 'register_subtitle' => 'Coach and gym accounts are reviewed before activation.',
        'no_account' => 'No coach account yet?', 'member_login' => 'Member login', 'are_you_coach' => 'Are you a coach or gym? Coach portal',
        'submit_request' => 'Submit request', 'pending_review' => 'Request received. You can log in once an administrator activates your account.',
        'dashboard' => 'My clients', 'dashboard_subtitle' => 'Members who granted you access.', 'clients' => 'Clients',
        'consent_note' => 'You only see what each member chose to share, and they can revoke access at any time. Plans are read-only.',
        'no_clients' => 'No clients yet', 'no_clients_hint' => 'Ask members to add your email (:email) or coach code (:code) under My coach.',
        'last_workout' => 'Last workout', 'scopes' => 'Shared', 'read_only' => 'Read-only view, shared with consent',
    ],
    'coach_access' => [
        'title' => 'Coach access', 'subtitle' => 'Share your plan and progress with a coach or gym. You can revoke at any time.',
        'coach_email' => 'Coach email', 'what_to_share' => 'What to share', 'grant' => 'Grant access',
        'granted' => 'Access granted to :name.', 'revoked' => 'Access revoked.', 'revoke' => 'Revoke',
        'revoke_confirm' => 'Revoke this coach\'s access?', 'not_found' => 'No active coach account with this email.',
        'scope' => ['plans' => 'Plan', 'logs' => 'Workout log', 'progress' => 'Records', 'screening' => 'Safety status'],
    ],
    'my_coach' => [
        'title' => 'My coach', 'subtitle' => 'Link your coach to share your progress and see their full profile.',
        'empty_title' => 'No coach linked yet',
        'empty_body' => 'Enter your coach\'s email or coach code below. You choose what they can see and can unlink at any time.',
        'link_title' => 'Link a coach', 'change_title' => 'Change or add a coach',
        'link_subtitle' => 'Only approved FITWIZZ coaches can be linked. Linking gives your consent to share the selected data.',
        'identifier' => 'Coach email or code', 'identifier_hint' => 'Ask your coach for their email or 8-character FITWIZZ code.',
        'replace' => 'Replace my current coach (they lose access immediately)', 'submit' => 'Link coach',
        'linked' => ':name is now linked as your coach.', 'unlinked' => 'Coach unlinked.',
        'change' => 'Change', 'unlink' => 'Unlink', 'unlink_confirm' => 'Unlink this coach? They will immediately lose access to your data.',
        'status_active' => 'Active', 'status_inactive' => 'Account inactive', 'not_accepting' => 'Not accepting new clients',
        'linked_since' => 'Linked since', 'shared' => 'Shared with this coach',
        'specialties' => 'Specialties', 'experience' => 'Experience', 'years' => '{0} Less than a year|{1} :n year|[2,*] :n years',
        'availability' => 'Availability', 'location' => 'Location / gym', 'certifications' => 'Certifications', 'about' => 'About',
        'contact' => 'Contact', 'whatsapp' => 'WhatsApp',
        'contact_hidden' => 'This coach keeps contact details private. Reach them through your gym.',
        'inactive_note' => 'This coach account is currently inactive. Contact details are hidden.',
        'errors' => [
            'not_found' => 'No approved coach matches this email or code.',
            'self' => 'You cannot link yourself as a coach.',
            'not_member' => 'Only member accounts can link a coach.',
            'not_accepting' => 'This coach is not accepting new clients right now.',
        ],
    ],
    'coach_profile' => [
        'nav' => 'My profile', 'title' => 'My coach profile', 'subtitle' => 'Members who link you see this profile.',
        'code' => 'Your coach code', 'code_hint' => 'Share this code (or your email) so members can link you.',
        'copy' => 'Copy', 'copied' => 'Copied!',
        'headline' => 'Headline', 'headline_hint' => 'e.g. Strength & conditioning coach',
        'specialties' => 'Specialties', 'specialties_hint' => 'Separate with commas',
        'certifications' => 'Certifications', 'certifications_hint' => 'One per line',
        'years_experience' => 'Years of experience', 'availability' => 'Availability', 'availability_hint' => 'e.g. Sun–Thu, 17:00–21:00',
        'location' => 'Location / gym', 'bio' => 'About you', 'whatsapp' => 'WhatsApp',
        'accepting_clients' => 'Accepting new clients',
        'show_contact' => 'Show my email, phone and WhatsApp to linked members',
        'save' => 'Save profile', 'saved' => 'Profile saved.',
    ],
    'pages' => ['help' => 'Help', 'safety' => 'Exercise safety', 'terms' => 'Terms', 'privacy' => 'Privacy'],
    'home' => [
        'meta_title' => 'Smart, safe training plans', 'nav_features' => 'Features', 'open_app' => 'Open my app',
        'cta_start' => 'Start free', 'admin' => 'Administration',
        'footer_tagline' => 'Bilingual sport & wellness platform: balanced plans, safety first, realistic progress.',
        'badge' => 'Arabic · English · Mobile-first',
        'hero_title' => 'Your balanced training plan, built safely in 3 minutes',
        'hero_subtitle' => 'FITWIZZ screens your health first, then builds a weekly plan that fits your goal, level, equipment and schedule — with cardio, recovery, nutrition guidance and a PDF report.',
        'hero_note' => 'Educational guidance, not medical advice. Free starter plan.',
        'preview_title' => 'Your week',
        'features_title' => 'Everything a sensible plan needs',
        'features_subtitle' => ':n exercises across :p movement patterns, chosen for your equipment, level and safety.',
        'features' => [
            'safety' => ['title' => 'Safety screening', 'body' => 'Symptoms, conditions and injuries adapt your plan — or pause it until a clinician confirms.'],
            'plans' => ['title' => 'Balanced weekly plans', 'body' => 'Full body, upper/lower, PPL, core and conditioning — never every muscle in one session.'],
            'cardio' => ['title' => 'Cardio that fits', 'body' => 'Walking, cycling, running and intervals, with low-impact options when needed.'],
            'library' => ['title' => 'Exercise library', 'body' => 'Target muscles, equipment, level, sets/reps, rest, coaching cues and alternatives.'],
            'progress' => ['title' => 'Progress & records', 'body' => 'Workout history, consistency streaks, personal records and optional measurements.'],
            'nutrition' => ['title' => 'Nutrition & hydration', 'body' => 'A flexible, non-medical framework plus supplement education with clinician warnings.'],
            'reminders' => ['title' => 'Gentle reminders', 'body' => 'Water, meals, movement, sleep and workouts at your local time.'],
            'report' => ['title' => 'Dated PDF report', 'body' => 'Profile, plan, nutrition, recovery and log in Arabic or English, ready to share.'],
        ],
        'steps_title' => 'How it works',
        'steps' => [
            1 => ['title' => 'Tell us about you', 'body' => 'Profile, goal, schedule, equipment and food preferences.'],
            2 => ['title' => 'Quick safety check', 'body' => 'A short health screen decides how cautious your plan should be.'],
            3 => ['title' => 'Train, log, review', 'body' => 'Follow your week, log sessions and review every 4–6 weeks.'],
        ],
        'safety_title' => 'Safety first, always',
        'safety_body' => 'Red-flag symptoms pause automatic plans until a clinician clears you. Injuries and conditions remove unsuitable exercises. We give ranges, never promises.',
        'coach_title' => 'For coaches & gyms',
        'coach_body' => 'Members can share their plan and progress with you by consent. Read-only, revocable, private by default.',
        'eyebrow' => 'Train smart · Lift safe · Progress for real',
        'hero_display' => ['Build', 'a stronger', 'you.'],
        'stats' => ['exercises' => 'Exercises', 'patterns' => 'Movement patterns', 'days' => 'Day weekly plan', 'minutes' => 'Minutes to start'],
        'marquee' => ['Strength', 'Cardio', 'Mobility', 'Recovery', 'Discipline', 'Consistency', 'Safety first'],
        'session' => ['title' => "Today's session", 'focus' => 'Upper body · Push', 'sets' => 'Sets done', 'streak' => 'Week streak'],
        'programs_eyebrow' => 'Programs', 'programs_title' => 'Pick your goal. We build the week.',
        'programs' => [
            'strength' => ['title' => 'Build strength', 'body' => 'Progressive full-body and split programs with sets, reps and rest that match your level.'],
            'cardio' => ['title' => 'Burn & condition', 'body' => 'Walking, cycling, running and intervals — with low-impact options when you need them.'],
            'mobility' => ['title' => 'Move better', 'body' => 'Mobility and core work that keeps joints happy and lifts clean.'],
            'recovery' => ['title' => 'Recover harder', 'body' => 'Sleep, hydration, deloads and rest days built into the plan, not bolted on.'],
        ],
        'features_eyebrow' => 'Inside FITWIZZ',
        'steps_eyebrow' => 'How it works',
        'coach_eyebrow' => 'For coaches & gyms',
        'final_title' => 'Your first plan is three minutes away.',
        'final_body' => 'Free to start. Safety-checked. Built around your goal, your equipment and your week.',
    ],
];
