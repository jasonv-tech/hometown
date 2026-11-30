<?php

declare(strict_types=1);

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Laravel\Sanctum\Http\Middleware\AuthenticateSession;
use Laravel\Sanctum\Sanctum;

return [

    // Stateful Domains.

    'stateful' => explode(',', (string) env('SANCTUM_STATEFUL_DOMAINS', sprintf(
        '%s%s',
        'localhost,localhost:3000,127.0.0.1,127.0.0.1:8000,::1',
        Sanctum::currentApplicationUrlWithPort(),
    ))),

    // Sanctum Guards.

    'guard' => ['web'],

    // Expiration Minutes.

    // Keep mobile/API tokens persistent by default (1 year).
    // Override with SANCTUM_EXPIRATION in production as needed.
    'expiration' => env('SANCTUM_EXPIRATION', 525600),

    // Token Prefix.

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),

    // Sanctum Middleware.

    'middleware' => [
        'authenticate_session' => AuthenticateSession::class,
        'encrypt_cookies' => EncryptCookies::class,
        'validate_csrf_token' => ValidateCsrfToken::class,
    ],

];
