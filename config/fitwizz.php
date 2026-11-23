<?php

declare(strict_types=1);

return [
    // Default UI language when neither the session nor the user chose one (independent of APP_LOCALE).
    'default_locale' => env('FITWIZZ_LOCALE', 'ar'),

    // Provisioned by RoleAndPermissionSeeder (replaces config/marketplace.php).
    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME', 'FITWIZZ Admin'),
        'email' => env('SUPER_ADMIN_EMAIL'),
        'phone' => env('SUPER_ADMIN_PHONE'),
        'password' => env('SUPER_ADMIN_PASSWORD'),
    ],

    // Freemium / Premium / Coach hooks (App\Services\Billing\Entitlements).
    'tiers' => [
        'free' => [
            'features' => ['pdf_export'],
            'plan_generations_per_week' => 1,
        ],
        'premium' => [
            'features' => ['pdf_export', 'advanced_splits', 'unlimited_regeneration', 'progress_analytics'],
            'plan_generations_per_week' => null,
        ],
        'coach' => [
            'features' => ['pdf_export', 'advanced_splits', 'unlimited_regeneration', 'progress_analytics', 'coach_dashboard'],
            'plan_generations_per_week' => null,
        ],
    ],

    // PDF reports via spatie/browsershot (headless Chrome). Leave paths empty to auto-detect.
    'pdf' => [
        'chrome_path' => env('PDF_CHROME_PATH'),
        'node_binary' => env('PDF_NODE_BINARY'),
        'npm_binary' => env('PDF_NPM_BINARY'),
        'no_sandbox' => (bool) env('PDF_NO_SANDBOX', false), // true when running as root (Docker/Linux)
        'timeout' => (int) env('PDF_TIMEOUT', 60),
        'font_stack' => "'Noto Naskh Arabic', 'Noto Sans Arabic', 'Segoe UI', Tahoma, 'DejaVu Sans', Arial, sans-serif",
    ],

    // Demo accounts created by DemoSeeder (local / staging only).
    'demo' => [
        'enabled' => (bool) env('FITWIZZ_DEMO', env('APP_ENV') !== 'production'),
        'email' => env('FITWIZZ_DEMO_EMAIL', 'demo@fitwizz.test'),
        'phone' => env('FITWIZZ_DEMO_PHONE', '0550000001'),
        'coach_email' => env('FITWIZZ_DEMO_COACH_EMAIL', 'coach@fitwizz.test'),
        'coach_phone' => env('FITWIZZ_DEMO_COACH_PHONE', '0550000002'),
        'password' => env('FITWIZZ_DEMO_PASSWORD', 'password123'),
    ],

    // Extra (non-admin) staff allowed to record clinician clearance, comma-separated emails.
    'clinical_staff' => array_values(array_filter(array_map('trim', explode(',', (string) env('FITWIZZ_CLINICAL_STAFF', ''))))),
];
