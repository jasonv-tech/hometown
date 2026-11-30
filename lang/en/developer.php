<?php

declare(strict_types=1);

// What the developer portal's server says back to the owner; the pages carry their own words.
return [
    'usage_from' => 'Use dates like 2026-10-01.',
    'usage_range' => 'Choose a range of :days days or fewer.',
    'rate_task_unknown' => 'Hometown does not price this task. A rate can change a task Hometown prices, not add one.',
    'rate_empty' => 'Set the hourly rate, the hours, or both.',
    'rate_cap' => 'This environment already has :cap task rates. Remove one first.',
    'stripe_down' => 'Stripe did not answer. Try again in a minute.',
    'terms_tick' => 'Tick the box to accept the API Terms and the Data Processing Agreement.',
    'retention_confirm_zero' => 'With 0 days every stored request body is deleted now. Confirm to continue.',
    'estimate_not_found' => 'No estimate of this account has that id or request_id.',
    'signup_exists' => 'You already have an API account.',
    'signup_terms' => 'Accept the API Terms and the Data Processing Agreement to open the account.',
    'signup_region' => 'Hometown does not price jobs in this region yet. Choose one of the regions listed.',
    'cidr_invalid' => 'Each address is an IP or a range like 203.0.113.0/24.',
    'cidr_needed' => 'During the beta a live key needs the addresses your servers call from.',
    'playground_key' => 'The playground takes a test key, one that starts with hw_test_.',
    'playground_path' => 'The playground calls paths under /v1 only.',
    'api_down' => 'The API did not answer. Try again in a moment.',
    'live_terms' => 'Accept the current API Terms and Data Processing Agreement before making a live key.',
    'live_email' => 'Verify your email address before making a live key.',
    'live_phone' => 'Add a phone number to your account before making a live key.',
    'live_card' => 'A live key needs a card on file. Add one in Billing.',
];
