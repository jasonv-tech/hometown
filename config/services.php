<?php

declare(strict_types=1);

return [
    // Third Party Services.
    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
        // whsec_... from the webhook endpoint in Resend's dashboard.
        'webhook_secret' => env('RESEND_WEBHOOK_SECRET'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'openai' => [
        'base' => env('OPENAI_API_BASE', 'https://api.openai.com'),
        'key' => env('OPENAI_API_KEY'),
        // GPT-6 (September 2026). Sol for the chat, the scope extractor and the photos: it matched gpt-5.4-mini on 11
        // of 12 real requests where Luna missed a quantity and priced nothing.
        'model' => env('OPENAI_MODEL', 'gpt-6-sol'),
        'vision_model' => env('OPENAI_VISION_MODEL', 'gpt-6-sol'),
        // Receipts and a job typed as text: simple structured extraction.
        'receipt_model' => env('OPENAI_RECEIPT_MODEL', 'gpt-6-luna'),
        // Reads the customer's message and reviews each reply against a schema.
        'review_model' => env('OPENAI_REVIEW_MODEL', 'gpt-6-luna'),
        'verify' => (bool) env('OPENAI_VERIFY', true),
        // Read-only organisation key for ai:usage:reconcile. Never the app's key.
        'admin_key' => env('OPENAI_ADMIN_KEY'),
        'usage_project_id' => env('OPENAI_USAGE_PROJECT_ID'),
        'usage_api_key_id' => env('OPENAI_USAGE_API_KEY_ID'),
    ],

    'deepseek' => [
        'base' => env('DEEPSEEK_API_BASE', 'https://api.deepseek.com'),
        'key' => env('DEEPSEEK_API_KEY'),
        'model' => env('DEEPSEEK_MODEL', 'deepseek-chat'),
        'verify' => (bool) env('DEEPSEEK_VERIFY', true),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URL'),
        'calendar_redirect' => env('GOOGLE_CALENDAR_REDIRECT_URL'),
        'maps_api_key' => env('GOOGLE_MAPS_API_KEY'),
        'place_id' => env('GOOGLE_PLACE_ID'),
        // Business Profile: the consent callback, and the Pub/Sub push that says a review changed.
        'business_redirect' => env('GOOGLE_BUSINESS_REDIRECT_URL', rtrim((string) env('APP_URL', ''), '/').'/auth/google/business/callback'),
        'pubsub_topic' => env('GOOGLE_PUBSUB_TOPIC'),
        'pubsub_service_account' => env('GOOGLE_PUBSUB_SERVICE_ACCOUNT'),
        'pubsub_verify_token' => env('GOOGLE_PUBSUB_VERIFY_TOKEN'),
        'business_consent_version' => '2026-10-18',
        // Every OAuth client ID whose id_token the mobile app may present. Google Sign-In on a phone signs the token
        // with the platform client (iOS / Android), but the `aud` can also be the Web client when the app passes
        // serverClientId. Accept all of them so login works on every platform. More in docs/internal/audit/services.md.
        'allowed_audiences' => array_values(array_filter(array_map(
            trim(...),
            explode(',', (string) env('GOOGLE_ALLOWED_AUDIENCES', (string) env('GOOGLE_CLIENT_ID')))
        ), static fn (string $v): bool => $v !== '')),
    ],

    'telnyx' => [
        // V2 API key. Absent -> the Telnyx service degrades to a no-op.
        'api_key' => env('TELNYX_API_KEY'),
        // Ed25519 public key that verifies webhook signatures.
        'public_key' => env('TELNYX_PUBLIC_KEY'),
        // Messaging profile every business-line number is attached to; numbers
        // added to it inherit the 10DLC campaign assignment automatically.
        'messaging_profile_id' => env('TELNYX_MESSAGING_PROFILE_ID'),
        // Default sender for platform-level texts (the first purchased number).
        'default_from' => env('TELNYX_DEFAULT_FROM'),
    ],

    'revenuecat' => [
        // Shared bearer token set on the RevenueCat webhook, which authenticates inbound subscriber events. Optional in
        // dev.
        'webhook_secret' => env('REVENUECAT_WEBHOOK_SECRET'),
    ],

    'apple' => [
        // Sign in with Apple: the id_token's `aud` must equal the app's bundle
        // id (native flow). CSV so a future Service ID (web flow) can be added.
        'client_ids' => array_filter(array_map(trim(...), explode(
            ',',
            (string) env('APPLE_CLIENT_IDS', 'com.hometown.wfskills'),
        )), static fn (string $v): bool => $v !== ''),
    ],

    // Live retail pricing for the AI estimator's material list (docs/13):
    // SerpApi's home_depot / lowes engines. When the key is absent the
    // estimator keeps the model's price guesses (flagged 'approximate').
    'serpapi' => [
        'key' => env('SERPAPI_KEY'),
    ],
    // The open edition prices jobs through the Estimate API with the install's own key.
    'hometown' => [
        'api_url' => env('HOMETOWN_API_URL', 'https://api.wfskills.com'),
        'api_key' => env('HOMETOWN_API_KEY'),
    ],

];
