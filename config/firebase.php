<?php

declare(strict_types=1);

/**
 * Firebase Cloud Messaging (push) configuration. `credentials` points at the service-account JSON used by
 * App\Services\PushNotifier to mint the FCM HTTP v1 OAuth token. Read through config (not env() directly) so it
 * survives `config:cache`, where env() returns null outside config files.
 */

return [
    'credentials' => env('FIREBASE_CREDENTIALS', env('GOOGLE_APPLICATION_CREDENTIALS')),
];
