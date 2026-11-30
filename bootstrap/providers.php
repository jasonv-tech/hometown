<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use App\Providers\AuthServiceProvider;
use App\Providers\CrmEventsServiceProvider;
use App\Providers\LoadTestServiceProvider;
use App\Providers\MessagingServiceProvider;

return [
    AppServiceProvider::class,
    AuthServiceProvider::class,
    CrmEventsServiceProvider::class,
    LoadTestServiceProvider::class,
    MessagingServiceProvider::class,
];
