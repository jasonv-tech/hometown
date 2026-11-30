<?php

declare(strict_types=1);

return [
    'leak_redacted' => 'Could you tell us a little more about the job?',

    // Each line of a quote's breakdown; the engine writes the same English text itself.
    'steps' => [
        'general_scope_by_hour' => 'Scope: :trade (:action). No size given, so it is priced from about :hours_label on site and confirmed when the pro sees it',
        'general_scope' => 'Scope: :qty :unit of :trade (:action)',
        'hours' => 'Hours: :qty x :per per :unit_one = :total labor hours',
        'hours_raised' => 'Hours: :qty x :per per :unit_one = :total labor hours, raised to this work\'s :minimum h minimum',
        'hours_setup' => 'Hours: :setup setup + (:qty x :per per :unit_one) = :total labor hours',
        'hours_setup_raised' => 'Hours: :setup setup + (:qty x :per per :unit_one) = :total labor hours, raised to this work\'s :minimum h minimum',
        'crew_on_site' => 'Crew of :crew: about :hours hours on site',
        'general_rate_own' => 'Rate: $:low-$:high/hr, around this pro\'s own rate of $:lead/hr',
        'general_rate_business' => 'Rate: $:low-$:high/hr, around this business\'s own rate of $:lead/hr',
        'general_rate_band' => 'Rate: $:low-$:high/hr, capped at what :trade work can bill',
        'general_rate' => 'Rate: $:low-$:high/hr for general contractor work',
        'extra_person' => 'Each extra person: + $:rate/hr (:extra extra)',
        'general_labor' => 'Labor: :hours h on site x $:low-$:high/hr = $:min-$:max',
        'trip_minimum' => 'Charged as a :hours-hour minimum: the job is shorter than that, and the trip out is the same either way',
        'band_scope_by_hour' => 'Scope: :trade (:action). No size given, so it is priced from about :hours_label on site and confirmed when the pro sees it',
        'band_scope_by_hour_crew' => 'Scope: :trade (:action). No size given, so it is priced from about :hours_label on site with a crew of :crew and confirmed when the pro sees it',
        'rate_skill' => 'Rate: $:rate/hr, this pro\'s own rate for :trade',
        'rate_company' => 'Rate: $:rate/hr, this pro\'s shop rate',
        'rate_tenant' => 'Rate: $:rate/hr, this business\'s own rate',
        'rate_override' => 'Rate: $:rate/hr, the rate given for this estimate',
        'rate_going' => 'Rate: $:rate/hr, going rate for :trade work',
        'labor_man_hours' => 'Labor: :hours labor hours x $:rate = $:total',
        'band_scope' => 'Scope: :qty :unit of :trade (:action)',
        'band_rate_skill' => 'Rate: $:rate/hr, this pro\'s own rate for :trade',
        'band_rate_company' => 'Rate: $:rate/hr, this pro\'s shop rate',
        'band_rate_capped' => 'Rate: $:rate/hr, capped at the top of what :trade work goes for',
        'band_rate_floor' => 'Rate: $:rate/hr, raised to the floor for :trade work',
        'band_rate_going' => 'Rate: $:rate/hr, going rate for :trade work, no rate on file',
        'band_labor' => 'Labor: :hours h x $:rate = $:total',
        'band_crew' => 'Crew of :crew: same :hours labor hours and the same cost, finished in about :elapsed hours on site',
    ],

    'hours' => ':count hour|:count hours',

    // Singular|plural.
    'units' => [
        'each' => 'unit|units',
        'hour' => 'hour|hours',
        'linear_foot' => 'linear foot|linear feet',
        'room' => 'room|rooms',
        'sq_ft' => 'square foot|square feet',
        'visit' => 'visit|visits',
    ],
];
