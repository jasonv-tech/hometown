<?php

declare(strict_types=1);

return [
    'maps_api_key' => env('GOOGLE_MAPS_API_KEY'),
    'country_bias' => env('GEO_COUNTRY_BIAS', 'US'),
    'default_radius_km' => (int) env('GEO_DEFAULT_RADIUS_KM', 50),
];
