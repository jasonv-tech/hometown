<?php

declare(strict_types=1);

use Illuminate\Support\Str;

return [

    // Default Session Driver.

    'driver' => env('SESSION_DRIVER', 'database'),

    // Session Lifetime.

    'lifetime' => (int) env('SESSION_LIFETIME', 10080),

    'expire_on_close' => env('SESSION_EXPIRE_ON_CLOSE', false),

    // Session Encryption.

    'encrypt' => env('SESSION_ENCRYPT', false),

    // Session File Location.

    'files' => storage_path('framework/sessions'),

    // Session Database Connection.

    'connection' => env('SESSION_CONNECTION'),

    // Session Database Table.

    'table' => env('SESSION_TABLE', 'sessions'),

    // Session Cache Store.

    'store' => env('SESSION_STORE'),

    // Session Sweeping Lottery.

    'lottery' => [2, 100],

    // Session Cookie Name.

    'cookie' => env(
        'SESSION_COOKIE',
        Str::slug((string) env('APP_NAME', 'laravel'), '_').'_session'
    ),

    // Session Cookie Path.

    'path' => env('SESSION_PATH', '/'),

    // Session Cookie Domain.

    'domain' => in_array(env('SESSION_DOMAIN'), [null, '', 'localhost', '127.0.0.1'], true)
        ? null
        : env('SESSION_DOMAIN'),

    // HTTPS Only Cookies.

    'secure' => env('SESSION_SECURE_COOKIE', env('APP_ENV') === 'production'),

    // HTTP Access Only.

    'http_only' => env('SESSION_HTTP_ONLY', true),

    // Same-Site Cookies.

    'same_site' => env('SESSION_SAME_SITE', 'lax'),

    // Partitioned Cookies.

    'partitioned' => env('SESSION_PARTITIONED_COOKIE', false),

];
