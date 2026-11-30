<?php

declare(strict_types=1);

return [
    'connect' => [
        'type' => env('STRIPE_CONNECT_TYPE', 'standard'),
        'client_id' => env('STRIPE_CONNECT_CLIENT_ID'),
        'platform_fee_bps' => (int) env('STRIPE_PLATFORM_FEE_BPS', 0),
        'collect_fee_on' => env('STRIPE_FEE_COLLECT_ON', 'none'),
    ],
    'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    'platform_secret' => env('STRIPE_SECRET'),
    'publishable_key' => env('STRIPE_PUBLISHABLE_KEY'),
    // stripe-mock in the tests (http://localhost:12111); Stripe everywhere else.
    'api_base' => env('STRIPE_API_BASE', 'https://api.stripe.com'),

    // The Estimate API's own billing (E3): its webhooks, meters, prices and portal.
    'billing' => [
        'webhook_secret' => env('STRIPE_BILLING_WEBHOOK_SECRET'),
        'thin_webhook_secret' => env('STRIPE_THIN_WEBHOOK_SECRET'),
        'meter_event_name' => env('STRIPE_METER_EVENT_NAME', 'hometown_credits'),
        'meter_id' => env('STRIPE_METER_ID'),
        'records_meter_event_name' => env('STRIPE_RECORDS_METER_EVENT_NAME', 'records.stored'),
        'records_meter_id' => env('STRIPE_RECORDS_METER_ID'),
        'tax_enabled' => (bool) env('STRIPE_TAX_ENABLED', false),
        'portal_configuration' => env('STRIPE_PORTAL_CONFIGURATION'),
        'currencies' => ['usd', 'eur', 'gbp', 'mxn'],
    ],
];
