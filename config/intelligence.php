<?php

declare(strict_types=1);

use Hometown\Intelligence\IntelligenceServiceProvider;

return [
    // hometown: the private package is installed; community: the open edition.
    'edition' => env('HOMETOWN_EDITION', class_exists(IntelligenceServiceProvider::class) ? 'hometown' : 'community'),

    // none, community or hometown; HOMETOWN_ASSISTANT=off publishes none.
    'assistant' => env('HOMETOWN_ASSISTANT', 'hometown'),

    // off, remote (the Estimate API with a key) or local (the engine in this install).
    'estimator' => env('HOMETOWN_ESTIMATOR', 'local'),

    // vision: the description's own hours (today); estimator: the engine's hours, once the owner approves the comparison.
    'photo_engine' => env('HOMETOWN_PHOTO_ENGINE', 'vision'),

    'default_region' => env('HOMETOWN_DEFAULT_REGION', 'US-MS'),
];
