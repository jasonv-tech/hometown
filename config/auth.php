<?php

declare(strict_types=1);

use App\Models\User;

return [
    // Authentication Defaults.

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    // Authentication Guards.

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
        'api' => [
            'driver' => 'sanctum',
            'provider' => 'users',
        ],
        // The Business API's OAuth tokens (E4 B12); the app and the portal stay on Sanctum and the session.
        'oauth' => [
            'driver' => 'passport',
            'provider' => 'users',
        ],
    ],

    // User Providers.

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => User::class,
        ],
    ],

    // Resetting Passwords.

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_resets'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    // Password Confirmation Timeout.

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 600),

    // The name an authenticator app shows next to the six-digit code.
    'two_factor' => [
        'issuer' => env('TOTP_ISSUER', 'Hometown Workforce'),
        // Roles named in two-factor.role must have an app. Off only in the test suites, where the
        // panel's own tests sign in as admins; TwoFactorRequiredForRolesTest turns it back on.
        'enforce' => (bool) env('TWO_FACTOR_ENFORCE', true),
    ],
];
