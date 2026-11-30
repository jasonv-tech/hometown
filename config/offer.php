<?php

declare(strict_types=1);

return [

    // Launch giveaway.

    'free_until' => env('OFFER_FREE_UNTIL', '2026-12-01'),

    /**
     * What Workforce costs once the giveaway ends, as it reads in a sentence: "$24.99 a month, or $239.99 a year", or
     * "TBD". Every page, the plan FAQ and the three closing emails read it here, so the environment changes all of them.
     */
    'price_after' => env('OFFER_PRICE_AFTER', 'TBD'),

    /*
    | What Pro costs, read the same way: "$9.99 a month". Pro did not change
    | with the giveaway, so it has a default.
    */
    'pro_price' => env('OFFER_PRO_PRICE', '$9.99 a month'),

    /*
    | The three emails to the pros before the giveaway ends (14 days, 3 days
    | and the day itself; `offer:send-end-notices`). Off stops them.
    */
    'end_notices' => (bool) env('OFFER_END_NOTICES', true),

    /*
    | Stages held back, comma-separated ("3d"). Jason, 10 Nov 2026: no email to
    | the pros before December 1, so the three-day reminder of the 28th stays in.
    */
    'paused_stages' => array_values(array_filter(array_map(trim(...), explode(',', (string) env('OFFER_PAUSED_STAGES', ''))))),

    // How long an overdue job stays open.

    'stale_job_hours' => (int) env('OFFER_STALE_JOB_HOURS', 336),

];
