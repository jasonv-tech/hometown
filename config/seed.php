<?php

declare(strict_types=1);

// The back-office account a developer's database is seeded with (AdminV2Seeder).
return [
    'admin_v2' => [
        'email' => env('ADMIN_V2_SEED_EMAIL', 'admin-v2@hometown.local'),
        'password' => env('ADMIN_V2_SEED_PASSWORD', 'AdminV2!123'),
    ],
];
