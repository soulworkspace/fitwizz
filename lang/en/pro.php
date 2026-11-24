<?php

return [
    'nav' => [
        'chat' => 'Coach chat', 'assistant' => 'AI assistant', 'health' => 'Health', 'upgrade' => 'Go Pro',
    ],

    'subscription_status' => [
        'pending' => 'Pending', 'active' => 'Active', 'expired' => 'Expired', 'cancelled' => 'Cancelled', 'rejected' => 'Rejected',
    ],
    'payment_method' => [
        'chargily' => 'EDAHABIA / CIB', 'stripe' => 'Visa / Mastercard', 'ccp' => 'CCP transfer', 'baridimob' => 'BaridiMob',
    ],
    'payment_method_hint' => [
        'chargily' => 'Instant · via Chargily Pay', 'stripe' => 'Instant · international cards',
        'ccp' => 'Post office · upload receipt', 'baridimob' => 'Mobile transfer · upload receipt',
    ],

    'features' => [
        'coach_chat' => ['title' => 'Chat with your coach', 'body' => 'private messages & photos'],
        'video_calls' => ['title' => 'Video calls', 'body' => 'one-tap secure rooms with your coach'],
        'unlimited_assistant' => ['title' => 'Unlimited AI assistant', 'body' => 'nutrition swaps & plan tweaks'],
        'biometric_analytics' => ['title' => 'Health analytics', 'body' => '30 & 90-day blood pressure, sleep and hydration trends'],
        'detailed_reports' => ['title' => 'Detailed PDF reports', 'body' => 'share progress with your doctor or coach'],
        'unlimited_regeneration' => ['title' => 'Unlimited plan rebuilds', 'body' => 'adapt your plan any time'],
    ],

    'chat' => [
        'title' => 'Chat', 'your_coach' => 'Your coach', 'your_client' => 'Your client',
        'no_coach' => 'Link a coach first to start a conversation.',
        'message_coach' => 'Message', 'message_client' => 'Message',
        'placeholder' => 'Write a message…', 'attach' => 'Send a photo', 'uploading' => 'Uploading…',
        'empty' => 'No messages yet. Say hello!', 'load_older' => 'Load older messages',
        'slow_down' => 'You are sending too fast. Please wait a moment.',
        'link_inactive' => 'This coaching link is no longer active, so the conversation is read-only.',
        'locked_title' => 'Messaging is a Pro feature',
        'locked_member' => 'Upgrade to Pro to chat and video-call with your coach.',
        'locked_coach' => 'This client is on the free plan. Messaging unlocks when they upgrade to Pro.',
        'locked_short' => 'Messaging requires a Pro membership.',
        'calls_locked' => 'Video calls require a Pro membership.',
        'start_call' => 'Video call', 'join_call' => 'Join call', 'join' => 'Join',
        'you_started_call' => 'You started a video call', 'peer_started_call' => ':name started a video call',
        'call_ended' => 'Call ended', 'call_with' => 'Video call with :name',
        'minimize' => 'Leave', 'end_call' => 'End for both', 'connecting' => 'Connecting…',
    ],

    'assistant' => [
        'title' => 'AI fitness assistant',
        'subtitle' => 'Ask about food swaps, exercise substitutes and recovery. Answers use your profile and current plan.',
        'remaining' => '{0} No questions left today|{1} 1 of :max questions left today|[2,*] :n of :max questions left today',
        'unlimited' => 'Unlimited (Pro)', 'clear' => 'Clear', 'clear_confirm' => 'Delete the whole conversation?', 'cleared' => 'Conversation cleared.',
        'hello' => 'Hi! I am your FITWIZZ coach.',
        'hello_body' => 'I know your goal, equipment, safety screen and this week\'s plan. What can I help with?',
        'suggestions' => [
            'What can I eat instead of rice after training?',
            'My knee hurts on squats. What can I do instead?',
            'Give me a cheap high-protein breakfast.',
            'I only have 20 minutes today. How do I shorten my workout?',
        ],
        'question' => 'Question', 'placeholder' => 'Ask anything about training or nutrition…',
        'limit_reached' => 'You have used today\'s free questions. Come back tomorrow or go Pro for unlimited answers.',
        'slow_down' => 'Too many questions in a minute. Please wait a moment.',
        'disclaimer' => 'AI answers are educational and can be wrong. They do not replace a doctor or dietitian.',
        'errors' => [
            'not_configured' => 'The assistant is not configured yet (missing API key).',
            'bad_key' => 'The AI service rejected the API key. Check GEMINI_API_KEY.',
            'unavailable' => 'The assistant is temporarily unavailable. Please try again.',
        ],
    ],

    'health' => [
        'title' => 'Health tracking', 'subtitle' => 'Hydration, blood pressure, sleep and recovery: log daily and watch the trends.',
        'days' => ':n days', 'saved' => 'Saved.', 'no_data' => 'No data yet', 'date' => 'Date', 'note' => 'Note (optional)',
        'water' => 'Water', 'water_trend' => 'Hydration', 'amount_ml' => 'Amount (ml)', 'undo' => 'Undo last',
        'water_goal_hint' => 'Daily goal ≈ 35 ml per kg of body weight.', 'water_goal_default' => 'Add your weight in settings for a personal goal.',
        'glass' => 'Glass', 'bottle' => 'Bottle', 'can' => 'Can', 'liter' => 'Liter',
        'water_cap' => 'That is more than 10 L today. Please check the amount.',
        'water_goal_reached' => 'Daily water goal reached. Well done!',
        'blood_pressure' => 'Blood pressure', 'bp_trend' => 'Blood pressure (daily average)',
        'bp_hint' => 'Sit quietly for 5 minutes, arm at heart level.',
        'systolic' => 'Systolic', 'diastolic' => 'Diastolic', 'pulse' => 'Pulse', 'save_reading' => 'Save reading',
        'bp_category' => [
            'low' => 'Low', 'normal' => 'Normal', 'elevated' => 'Elevated', 'stage1' => 'High (stage 1)',
            'stage2' => 'High (stage 2)', 'crisis' => 'Very high',
        ],
        'bp_alert' => [
            'low' => 'Low reading. If you feel dizzy, faint or weak, sit or lie down, drink water and contact a doctor if it continues.',
            'stage2' => 'High reading. Avoid intense exercise today, re-measure after resting, and talk to a doctor if it stays high.',
            'crisis' => 'Very high reading. Rest and measure again in 5 minutes. If it stays this high or you have chest pain, headache or vision problems, seek emergency care now.',
        ],
        'sleep' => 'Sleep & recovery', 'sleep_trend' => 'Sleep duration', 'sleep_hint' => 'Log last night\'s sleep.',
        'last_sleep' => 'Last night: :h h', 'sleep_hours' => 'Hours slept', 'sleep_quality' => 'Sleep quality (1–5)',
        'recovery' => 'Muscle recovery (1–5)', 'save_sleep' => 'Save sleep', 'avg_sleep' => 'Avg :h h',
        'pro_title' => 'See 30 and 90-day trends', 'pro_body' => 'Pro unlocks long-range health analytics and detailed PDF reports.',
        'disclaimer' => 'Readings are for personal tracking and education only, not medical diagnosis.',
    ],

    'reviews' => [
        'rate_coach' => 'Rate your coach', 'your_review' => 'Your review', 'edit' => 'Edit',
        'stars' => '{1} 1 star|[2,*] :n stars', 'rating' => 'Rating', 'comment' => 'Comment',
        'comment_placeholder' => 'What did you like? (optional)', 'submit' => 'Publish review',
        'others' => 'Other members say', 'pick_stars' => 'Choose 1 to 5 stars.',
        'saved' => 'Thanks for your review!', 'deleted' => 'Review deleted.',
        'count' => '{0} No reviews yet|{1} 1 review|[2,*] :n reviews', 'title' => 'Reviews',
    ],

    'coach_location' => [
        'title' => 'Location', 'section' => 'Gym / club location', 'city' => 'City', 'address' => 'Address',
        'latitude' => 'Latitude', 'longitude' => 'Longitude', 'google_maps_url' => 'Google Maps link (optional)',
        'use_my_location' => 'Use my current location', 'locating' => 'Locating…',
        'location_error' => 'Could not get your location. Enter it manually.',
        'map_hint' => 'Members see an interactive map and a directions button.',
        'directions' => 'Directions', 'open_maps' => 'Open in Maps',
    ],

    'exercise' => [
        'watch_video' => 'Watch demo', 'target_muscle' => 'Target muscles', 'how_to' => 'How to do it',
        'mistakes' => 'Common mistakes', 'difficulty' => 'Difficulty', 'details' => 'Video & technique',
    ],

    'upgrade' => [
        'cta' => 'Upgrade to Pro', 'go_pro' => 'Go Pro',
        'title' => 'Train smarter with FITWIZZ Pro', 'title_pro' => 'You are Pro',
        'subtitle' => 'Coach chat & video calls, unlimited AI assistant, health analytics and detailed reports.',
        'active_until' => 'Your Pro membership is active until :date. Renewing adds time after this date.',
        'return_success' => 'Payment received. Your membership activates as soon as the payment provider confirms it (usually within a minute).',
        'return_failed' => 'The payment was not completed. You have not been charged; you can try again.',
        'pending_title' => 'Your transfer is being checked',
        'pending_body' => ':plan via :method, sent on :date. We activate it after verifying the receipt (usually within 24 h).',
        'choose_plan' => 'Choose your plan', 'renew' => 'Extend your membership', 'best_value' => 'Best value',
        'dzd' => 'DZD', 'duration' => '{1} 1 day|[2,*] :n days', 'per_month' => '≈ :p DZD / month',
        'payment' => 'Payment', 'payment_hint' => 'Choose how you want to pay.',
        'no_methods' => 'No payment method is configured yet. Please contact support.',
        'total' => 'Total',
        'transfer_to' => 'Send the exact amount to:',
        'manual' => ['account_name' => 'Name', 'ccp_account' => 'CCP account', 'ccp_key' => 'Key', 'baridimob_rip' => 'RIP'],
        'copy' => 'Copy',
        'manual_steps' => [
            'Transfer the exact amount shown above.',
            'Take a clear photo or screenshot of the receipt.',
            'Upload it here. We activate your membership after verification.',
        ],
        'payer_name' => 'Sender name', 'transfer_ref' => 'Transaction / receipt number (optional)',
        'receipt' => 'Payment receipt', 'receipt_hint' => 'Tap to upload a photo or PDF (max 5 MB)',
        'submit_manual' => 'Send for verification',
        'manual_submitted' => 'Receipt sent. We will activate your membership after verification.',
        'pay_now' => 'Pay securely with :method', 'secure_note' => 'You will be redirected to the payment provider\'s secure page.',
        'history' => 'Payment history',
        'errors' => [
            'invalid_method' => 'Please choose a valid plan and payment method.',
            'pending_exists' => 'You already have a transfer awaiting verification.',
            'gateway' => 'Could not reach the payment provider. Please try again or use another method.',
        ],
    ],
];
