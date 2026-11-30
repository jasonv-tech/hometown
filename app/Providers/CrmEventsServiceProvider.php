<?php

declare(strict_types=1);

namespace App\Providers;

use App\Listeners\Crm\RecordActivityListener;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/** The CRM's two subscribers: the timeline lines no service writes itself, and the automation rules. Laravel discovers every other listener. */
final class CrmEventsServiceProvider extends ServiceProvider
{
    /** @var list<class-string> */
    public const array SUBSCRIBERS = [RecordActivityListener::class];

    public function boot(): void
    {
        foreach (self::SUBSCRIBERS as $subscriber) {
            Event::subscribe($subscriber);
        }
    }
}
