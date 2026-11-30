<?php

declare(strict_types=1);

namespace Tests\Feature\Webhooks;

use App\Models\RevenueCatEvent;
use App\Models\StripeEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PruneWebhookEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_events_older_than_the_window_go_and_recent_ones_stay(): void
    {
        StripeEvent::create(['id' => 'evt_old', 'type' => 'charge.refunded', 'received_at' => now()->subDays(91), 'processed_at' => now()->subDays(91)]);
        StripeEvent::create(['id' => 'evt_new', 'type' => 'charge.refunded', 'received_at' => now()->subDays(2), 'processed_at' => now()->subDays(2)]);
        RevenueCatEvent::create(['id' => 'rc_old', 'type' => 'RENEWAL', 'received_at' => now()->subDays(91)]);
        RevenueCatEvent::create(['id' => 'rc_new', 'type' => 'RENEWAL', 'received_at' => now()->subDays(2)]);

        $this->command('stripe:events:prune', ['--days' => 90])->assertSuccessful();
        $this->command('revenuecat:events:prune', ['--days' => 90])->assertSuccessful();

        $this->assertSame(['evt_new'], StripeEvent::pluck('id')->all());
        $this->assertSame(['rc_new'], RevenueCatEvent::pluck('id')->all());
    }

    public function test_a_window_short_enough_to_let_a_retry_through_twice_is_refused(): void
    {
        StripeEvent::create(['id' => 'evt_week', 'type' => 'charge.refunded', 'received_at' => now()->subDays(10)]);

        $this->command('stripe:events:prune', ['--days' => 7])->assertFailed();

        $this->assertSame(1, StripeEvent::count());
    }
}
