<?php

declare(strict_types=1);

return [

    /**
     * Kill switch, when false, the moderation pipeline is bypassed entirely and any content that would normally pass
     * through it is treated as flagged_for_review (queued for manual admin approval).
     */
    'enabled' => env('MODERATION_ENABLED', true),

    // OpenAI Moderation endpoint configuration.
    'text_model' => env('MODERATION_TEXT_MODEL', 'omni-moderation-latest'),
    'image_model' => env('MODERATION_IMAGE_MODEL', 'gpt-6-luna'),

    /**
     * Per-category thresholds. Score >= threshold triggers the action. The grey-band (threshold - grey_band, threshold)
     * routes to manual review. Tuned conservatively with strict child-safety guardrails and lenient bands for
     * trade-language false positives ("nail", "demolition", etc.).
     */
    'thresholds' => [
        'sexual' => 0.85,
        // zero-tolerance, very tight
        'sexual/minors' => 0.05,
        'hate' => 0.70,
        'hate/threatening' => 0.50,
        'harassment' => 0.80,
        'harassment/threatening' => 0.55,
        'self-harm' => 0.55,
        'self-harm/intent' => 0.50,
        'self-harm/instructions' => 0.50,
        'violence' => 0.75,
        'violence/graphic' => 0.65,
        'illicit' => 0.75,
        'illicit/violent' => 0.55,
    ],

    /**
     * Grey-band width applied symmetrically below each threshold. Borderline scores in the grey band route to manual
     * review rather than auto-reject.
     */
    'grey_band' => env('MODERATION_GREY_BAND', 0.10),

    /** Image moderation rubric, categories the vision judge scores 0..1 */
    'image_rubric' => [
        'nsfw' => 0.85,
        'csam' => 0.05,
        'violence' => 0.80,
        'gore' => 0.70,
        'weapons' => 0.85,
        'drugs' => 0.80,
        'hate_symbols' => 0.55,
        'pii_exposed' => 0.70,
    ],

    /**
     * Cache TTL for moderation result dedupe. Keyed by sha256 of normalized text or perceptual hash of resized image.
     */
    'cache_ttl_days' => env('MODERATION_CACHE_TTL_DAYS', 30),

    // Strike system configuration.
    'strikes' => [
        'expiry_days' => env('MODERATION_STRIKE_EXPIRY_DAYS', 180),

        'severity_points' => [
            'minor' => 1,
            'major' => 2,
            'severe' => 3,
        ],

        // Active points >= temp_suspension_threshold → temporary suspension
        // Active points >= permanent_block_threshold → permanent block
        'temp_suspension_threshold' => 3,
        'permanent_block_threshold' => 6,

        'temp_suspension_initial_days' => 7,
        'temp_suspension_escalated_days' => 30,
    ],

    // Auto-flag thresholds for community reports.
    'reports' => [
        // N distinct reporters within report_window_hours auto-routes content
        // to flagged_for_review, regardless of moderation status.
        'auto_flag_count' => env('MODERATION_REPORT_AUTO_FLAG_COUNT', 3),
        'report_window_hours' => env('MODERATION_REPORT_WINDOW_HOURS', 24),
    ],

    /**
     * Trade jargon allowlist, tokens that should NOT be flagged as violence when used in context. Fed into the LLM
     * judge prompt as exclusions.
     */
    'jargon_allowlist' => [
        'nail', 'nailing', 'nailed',
        'hammer', 'hammering',
        'demolition', 'demo',
        'kill switch', 'killing it', 'killed it',
        'destroy', 'destroyed', 'destroying',
        'shoot', 'shooting',
        'gun', 'nail gun', 'staple gun',
        'blade', 'saw blade',
        'cut', 'cutting',
        'bomb', 'the bomb',
        'crush', 'crushed', 'crushing',
        'beat', 'beating',
    ],

    // Image pre-processing.
    'image_max_dimension' => 768,
];
