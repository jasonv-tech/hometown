<?php

declare(strict_types=1);

return [

    // | Switches for capabilities that roll out gradually: on for everyone, per user, or off.

    // CRM (Phases A-G)

    'crm_v1' => [
        'enabled' => env('FEATURE_CRM_V1', true),
        'per_user' => env('FEATURE_CRM_V1_PER_USER', true),
    ],

    'quotes_enabled' => [
        'enabled' => env('FEATURE_QUOTES_ENABLED', true),
    ],

    'stripe_enabled' => [
        'enabled' => env('FEATURE_STRIPE_ENABLED', false),
    ],

    'client_invites_enabled' => [
        'enabled' => env('FEATURE_CLIENT_INVITES_ENABLED', false),
    ],

    'quick_booking_enabled' => [
        'enabled' => env('FEATURE_QUICK_BOOKING_ENABLED', false),
    ],

    'ai_scripts' => [
        'enabled' => env('FEATURE_AI_SCRIPTS', false),
        'fallback_enabled' => env('FEATURE_AI_SCRIPTS_FALLBACK', true),
    ],

    'ai_provider_ranking' => [
        'enabled' => env('FEATURE_AI_PROVIDER_RANKING', false),
        'fallback_enabled' => env('FEATURE_AI_PROVIDER_RANKING_FALLBACK', true),
    ],

    'ai_health_score' => [
        'enabled' => env('FEATURE_AI_HEALTH_SCORE', false),
        'fallback_enabled' => env('FEATURE_AI_HEALTH_SCORE_FALLBACK', true),
    ],

    'ai_churn_risk' => [
        'enabled' => env('FEATURE_AI_CHURN_RISK', false),
        'fallback_enabled' => env('FEATURE_AI_CHURN_RISK_FALLBACK', true),
    ],

    'ai_quote_draft' => [
        'enabled' => env('FEATURE_AI_QUOTE_DRAFT', false),
        'fallback_enabled' => env('FEATURE_AI_QUOTE_DRAFT_FALLBACK', true),
    ],

    'ai_appointment_summary' => [
        'enabled' => env('FEATURE_AI_APPOINTMENT_SUMMARY', false),
        'fallback_enabled' => env('FEATURE_AI_APPOINTMENT_SUMMARY_FALLBACK', true),
    ],

    'automation_engine' => [
        'enabled' => env('FEATURE_AUTOMATION_ENGINE', false),
    ],

    'campaigns_enabled' => [
        'enabled' => env('FEATURE_CAMPAIGNS_ENABLED', false),
    ],

    'team_members' => [
        'enabled' => env('FEATURE_TEAM_MEMBERS', false),
    ],

    'legacy_inquiries_retired' => [
        'enabled' => env('FEATURE_LEGACY_INQUIRIES_RETIRED', false),
    ],

    // Stripe Connect onboarding (contractors connect their own Stripe
    // account, platform never holds funds). Schema + UI shipped; the
    // actual onboarding flow comes online in a follow-up release.
    'stripe_connect_enabled' => [
        'enabled' => env('FEATURE_STRIPE_CONNECT_ENABLED', true),
    ],

    // Social Network Expansion (Phases 1-7)

    'moderation_pipeline' => [
        'enabled' => env('FEATURE_MODERATION_PIPELINE', false),
        'per_user' => env('FEATURE_MODERATION_PIPELINE_PER_USER', true),
    ],

    'profile_extras_v1' => [
        'enabled' => env('FEATURE_PROFILE_EXTRAS_V1', false),
        'per_user' => env('FEATURE_PROFILE_EXTRAS_V1_PER_USER', true),
    ],

    'chat_commonalities' => [
        'enabled' => env('FEATURE_CHAT_COMMONALITIES', false),
        'per_user' => env('FEATURE_CHAT_COMMONALITIES_PER_USER', true),
    ],

    'social_feed_v1' => [
        'enabled' => env('FEATURE_SOCIAL_FEED_V1', false),
        'per_user' => env('FEATURE_SOCIAL_FEED_V1_PER_USER', true),
    ],

    'forum_v1' => [
        'enabled' => env('FEATURE_FORUM_V1', false),
        'per_user' => env('FEATURE_FORUM_V1_PER_USER', true),
    ],

    'community_reports' => [
        'enabled' => env('FEATURE_COMMUNITY_REPORTS', false),
        'per_user' => env('FEATURE_COMMUNITY_REPORTS_PER_USER', true),
    ],

    'realtime_v1' => [
        'enabled' => env('FEATURE_REALTIME_V1', false),
        'per_user' => env('FEATURE_REALTIME_V1_PER_USER', true),
    ],

    'search_v1' => [
        'enabled' => env('FEATURE_SEARCH_V1', false),
        'per_user' => env('FEATURE_SEARCH_V1_PER_USER', true),
    ],

];
