<?php

declare(strict_types=1);

// The Estimate API: its host, version, credit weights and limits.
return [
    'host' => (string) env('PLATFORM_HOST', 'api.wfskills.com'),

    // The market Hometown prices first: the region a new account starts on when its owner's country has none.
    'home_region' => env('PLATFORM_HOME_REGION', 'US-MS'),

    // The Monday of the week the beta opened (ADR-E2-02).
    'current_version' => env('PLATFORM_VERSION', '2026-10-05'),

    'credits' => [
        'weights' => [
            'estimate.text' => 10,
            'estimate.photo' => 25,
            'estimate.followup' => 5,
            'materials.list' => 25,
        ],
        // The operation each paid feature of the app opens, priced by the weights above.
        'features' => [
            'estimator.photo' => 'estimate.photo',
            'materials.list' => 'materials.list',
        ],
    ],

    // The developer program (E4 B13): how long a sandbox lasts, and when the program opens to anyone (ADR-E2-10).
    'developers' => [
        'sandbox_days' => (int) env('SANDBOX_ACCOUNT_DAYS', 90),
        'open' => (bool) env('DEVELOPERS_OPEN', false),
        'open_after' => ['paying_tenants' => 3, 'active_contractors' => 200],
    ],

    'limits' => [
        'rate_limit_per_minute' => 60,
        'daily_request_cap' => 5000,
        'sandbox_daily_cap' => 200,
        // Customers and records kept with the Records add-on, together, per tenant and environment.
        'records_cap' => 50000,
        'record_payload_bytes' => 64 * 1024,
        // Days the data stays after the add-on is turned off, so turning it back on finds it.
        'records_grace_days' => 30,
        // Model calls a tenant's requests may make in a day, apart from Hometown's own quota.
        'ai_daily_calls' => (int) env('PLATFORM_AI_DAILY_CALLS', 3000),
    ],

    'images' => [
        'max' => 4,
        'max_bytes' => 5 * 1024 * 1024,
        'mimes' => ['image/jpeg', 'image/png', 'image/webp'],
    ],

    'retention' => [
        'idempotency_hours' => 24,
        'max_retention_days' => 30,
        // Route, status, credits and latency of each request, kept for billing disputes and security.
        'request_metadata_months' => 13,
    ],

    'beta' => [
        // A live key needs an IP allowlist while the API is in private beta.
        'require_allowlist' => (bool) env('PLATFORM_BETA_ALLOWLIST', true),
    ],

    // Anyone may open an account from the developer portal; off until the API opens to the public.
    'self_signup' => (bool) env('PLATFORM_SELF_SIGNUP', false),

    // platform:open-public turns both switches above for good, and only once the load test has its report.
    'opening' => [
        'load_test_report' => 'docs/runbooks/evidencia/e3-k6.md',
    ],

    'portal' => [
        // The playground sends its calls here, as any client would, with the key the developer pastes.
        'playground_base' => env('PLATFORM_PLAYGROUND_BASE'),
        // A request's stored bodies past this size keep a note instead.
        'log_body_bytes' => 64 * 1024,
        // Task rows a tenant may override, per environment.
        'task_rates_cap' => 300,
    ],

    'moderation' => [
        'enabled' => (bool) env('PLATFORM_MODERATION', true),
    ],

    // Answers every estimate from the sandbox fixtures, for load tests; never in production.
    'stub_model' => (bool) env('PLATFORM_STUB_MODEL', false),

    'errors_base' => 'https://developers.wfskills.com/docs/errors/',

    // The API Terms and the Data Processing Agreement in docs/legal, versioned together by the date they took
    // effect. A new version asks every tenant again; a live key keeps working for grace_days after it.
    'legal' => [
        'version' => '2026-10-18',
        'grace_days' => 30,
        // Days between two reminders to an owner who has not accepted the current version.
        'reminder_every_days' => 7,
    ],

    // An estimate made with mode async: how long its credits stay held before it counts as lost.
    'async' => [
        'hold_minutes' => 15,
    ],

    // What the Estimate API sells, at the proposed prices until the list prices are decided;
    // the Stripe price ids come from billing:seed-stripe, kept in the environment.
    'packs' => [
        'credits_2500' => ['credits' => 2500, 'amount_cents' => 2500, 'expires_months' => 12, 'price' => env('STRIPE_PRICE_CREDITS_2500')],
        'credits_10000' => ['credits' => 10000, 'amount_cents' => 9000, 'expires_months' => 12, 'price' => env('STRIPE_PRICE_CREDITS_10000')],
        'credits_50000' => ['credits' => 50000, 'amount_cents' => 40000, 'expires_months' => 12, 'price' => env('STRIPE_PRICE_CREDITS_50000')],
    ],
    'plans' => [
        'api_business' => ['amount_cents' => 9900, 'included_credits' => 12000, 'price' => env('STRIPE_PRICE_API_BUSINESS_BASE'), 'metered_price' => env('STRIPE_PRICE_API_BUSINESS_METERED')],
        'records_addon' => ['amount_cents' => 1900, 'included_records' => 5000, 'overage_cents_per_1000' => 200, 'price' => env('STRIPE_PRICE_RECORDS_ADDON_BASE'), 'metered_price' => env('STRIPE_PRICE_RECORDS_ADDON_METERED')],
    ],
    'free_live' => ['monthly_credits' => 1000, 'requires_card' => true, 'requires_phone' => true],
    // What one credit costs in each currency, in its minor unit: the metered price and the worth of a Credit Grant.
    'credit_minor_units' => ['usd' => 1, 'eur' => 1, 'gbp' => 1, 'mxn' => 18],

    'billing' => [
        'low_balance_ratio' => 0.20,
        'past_due_failures_before_suspend' => 3,
        'past_due_window_days' => 14,
        'meter_batch_minutes' => 5,
        'reconcile_tolerance' => 0.005,
        'records_report_time' => '00:15',
    ],

    'keys' => [
        'expiring_notice_days' => 14,
    ],

    // Outgoing webhooks. The egress IP is published in the webhooks guide for receivers that allowlist.
    'webhooks' => [
        'max_endpoints' => 16,
        'timeout_seconds' => 10,
        'tolerance_seconds' => 300,
        'backoff' => [60, 300, 1800, 7200, 21600, 43200, 86400, 86400],
        'rotation_overlap_hours' => 24,
        'events_retention_days' => 30,
        'egress_ip' => env('PLATFORM_EGRESS_IP'),
        // A receiver on this machine (http or https on 127.0.0.1, localhost or ::1), for the local walk; ignored outside local and testing.
        'allow_loopback' => (bool) env('PLATFORM_WEBHOOKS_ALLOW_LOOPBACK', false),
    ],

    // When a key's traffic looks unlike its own past (AnomalyDetector).
    'anomaly' => [
        'spend_velocity' => ['window_minutes' => 60, 'min_credits' => 500, 'p95_multiplier' => 5, 'baseline_days' => 7],
        // Needs a country header set by the platform's own proxy; without one the rule stays off.
        'new_country' => [
            'enabled' => (bool) env('PLATFORM_ANOMALY_NEW_COUNTRY', false),
            'header' => env('PLATFORM_COUNTRY_HEADER'),
        ],
        'night_burst' => ['from' => '01:00', 'to' => '05:00', 'min_requests' => 200, 'multiplier' => 10],
        'error_ratio' => ['window_minutes' => 15, 'min_requests' => 100, 'ratio' => 0.50],
    ],
];
