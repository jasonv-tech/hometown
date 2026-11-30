<?php

declare(strict_types=1);

use App\Support\Typed;

return [

    // Default Mailer.

    'default' => env('MAIL_MAILER', 'log'),

    // Mailer Configurations.

    'mailers' => [

        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'url' => env('MAIL_URL'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => env('MAIL_PORT', 2525),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => null,
            'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        ],

        'ses' => [
            'transport' => 'ses',
        ],

        'postmark' => [
            'transport' => 'postmark',
        ],

        'resend' => [
            'transport' => 'resend',
        ],

        'sendmail' => [
            'transport' => 'sendmail',
            'path' => env('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -bs -i'),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

        'failover' => [
            'transport' => 'failover',
            'mailers' => [
                'smtp',
                'log',
            ],
            'retry_after' => 60,
        ],

        'roundrobin' => [
            'transport' => 'roundrobin',
            'mailers' => [
                'ses',
                'postmark',
            ],
            'retry_after' => 60,
        ],

    ],

    // Global "From" Address.

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => env('MAIL_FROM_NAME', 'Example'),
    ],

    // Admin Booking Notification Recipients.
    'admin_recipients' => array_values(array_filter(array_map(
        trim(...),
        explode(',', (string) env('ADMIN_BOOKING_EMAILS', ''))
    ), static fn (string $v): bool => $v !== '')),

    // Support Address.
    // The address /support has published since the site opened, on the domain the team's mail
    // runs on. Set but empty, as .env.example leaves it, is unset too.
    'support_address' => Typed::filled(env('MAIL_SUPPORT_ADDRESS')) ?? 'support@hometownworkforce.com',

];
