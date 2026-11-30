<?php

declare(strict_types=1);

return [

    // Application Name.

    'name' => env('APP_NAME', 'Laravel'),

    // Application Environment.

    'env' => env('APP_ENV', 'production'),

    // QA/test accounts. Bookings or notifications involving any of these emails
    // are tagged [TEST] in admin/contractor emails so real activity is never
    // confused with QA. Comma-separated in QA_EMAILS; the QA account is default.
    'qa_emails' => array_filter(array_map(trim(...), explode(',', (string) env('QA_EMAILS', 'claude.qa.wf@gmail.com'))), static fn (string $v): bool => $v !== ''),

    'ai_provider' => env('AI_PROVIDER', 'openai'),

    // Read only by database/seeders/AdminUserSeeder, which refuses to run without it.
    'admin_seed_password' => env('ADMIN_SEED_PASSWORD'),

    // Application Debug Mode.

    'debug' => (bool) env('APP_DEBUG', false),

    // Application URL.

    'url' => env('APP_URL', 'http://localhost'),

    // Addresses the site answered on before it moved to APP_URL's host (wfskills.com and www.wfskills.com).
    // They keep serving the app, webhooks, signed links and calendar feeds, and send every page visit to the
    // same path on APP_URL's host (App\Http\Middleware\MoveToCanonicalHost).
    'legacy_hosts' => array_values(array_filter(
        array_map(trim(...), explode(',', (string) env('APP_LEGACY_HOSTS', ''))),
        static fn (string $host): bool => $host !== '',
    )),

    // Application Timezone.

    'timezone' => env('APP_TIMEZONE', 'UTC'),

    // Application Locale Configuration.

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    // Encryption Key.

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', '')), static fn (string $v): bool => $v !== ''),
    ],

    // Maintenance Mode Driver.

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],
];
