<?php

declare(strict_types=1);

return [

    // Labor floor.

    'labor_floor' => [
        'min_hourly' => (float) env('PRICING_MIN_HOURLY', 45),
    ],

    // Pricing engine.

    // Where a conversation's pricing state lives (PricingContext::state()).
    // Not the default cache: in production that store evicts keys.
    'state_store' => env('PRICING_STATE_STORE', 'database'),

    'engine' => [
        'mode' => env('PRICING_ENGINE', 'off'),

        // The Estimate API (E2): each model call waits this long, and a whole estimate,
        // extra jobs included, fits in the budget, well inside FPM's 60-second limit.
        'api_timeout' => (int) env('PRICING_ENGINE_API_TIMEOUT', 20),
        'api_budget' => (int) env('PRICING_ENGINE_API_BUDGET', 45),

        /**
         * The floor for showing up, in billable hours. Every trade has one and the engine had none: priced purely by
         * hours, a forty-minute job came out at $73, less than the fuel and the drive to reach it. More in
         * docs/internal/audit/pricing.md.
         */
        'trip_minimum_hours' => (float) env('PRICING_TRIP_MINIMUM_HOURS', 1.5),

        /**
         * Except for work that runs on a route. The minimum exists because somebody makes a special trip for you. A
         * pool tech, a lawn crew, a dog walker and a mobile oil-change van do not, they do fifteen stops in a day and
         * the driving is already in the price. More in docs/internal/audit/pricing.md.
         */
        /** A number this size is not a measurement of this unit. More in docs/internal/audit/pricing.md. */
        'quantity_ceiling' => [
            'room' => 30,
            'each' => 150,
            'linear_foot' => 2000,
            'sq_ft' => 20000,
            'hour' => 80,
            'visit' => 1,
        ],

        /*
         * And a backstop that does not care which unit was wrong: no
         * residential job in this table runs a month on site. The longest real
         * one is a deck at roughly four days.
         */
        'max_elapsed_hours' => 240,

        /**
         * Except for work that runs on a route. The minimum exists because somebody makes a special trip for you. A
         * pool tech, a lawn crew, a dog walker and a mobile oil-change van do not, they do fifteen stops in a day and
         * the driving is already in the price. More in docs/internal/audit/pricing.md.
         */
        'trip_minimum_exempt' => [
            'pet-auto',
            'lawn-outdoor',
            'specialty-services.pool.maintenance',
            'cleaning-services.gutter.clean',
        ],

        /**
         * What an hour of general contractor work costs: only specialists charge more than $100 an hour, so most jobs
         * run $75 to $100. More in docs/internal/audit/pricing.md.
         */
        'labor' => [
            'general_specialties' => ['home-improvement', 'assembly-installation'],
            'general_tasks' => ['essential-trades.handyman.general'],
            'hourly_min' => (float) env('PRICING_GENERAL_HOURLY_MIN', 75),
            'hourly_max' => (float) env('PRICING_GENERAL_HOURLY_MAX', 100),
            'helper_hourly' => (float) env('PRICING_HELPER_HOURLY', 30),
        ],

        /**
         * A job nobody can measure is priced by the hour, not asked about again. More in
         * docs/internal/audit/pricing.md.
         */
        'unmeasured' => [
            'min_hours' => 1.0,
            'max_hours' => 40.0,
        ],

    ],
];
