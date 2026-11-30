<?php

declare(strict_types=1);

return [
    // Android may send pros to the web to pay; iOS links out by storefront (ADR-05).
    'web_checkout_android' => (bool) env('STORE_WEB_CHECKOUT_ANDROID', true),
    // Pros who joined before this day keep every tool on their home; from it on, a new pro starts with the basics and
    // adds the rest from the store (Jason, 7-nov).
    'home_basics_since' => env('STORE_HOME_BASICS_SINCE', '2026-12-01'),
];
