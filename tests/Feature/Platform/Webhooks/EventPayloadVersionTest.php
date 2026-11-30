<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Webhooks;

use App\Actions\Platform\EventEmitter;
use App\Enums\Platform\ApiEventType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** An event is written in the version the tenant is pinned to, even after a newer version becomes current. */
final class EventPayloadVersionTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;
    use WebhookHelpers;

    public function test_the_body_and_the_header_carry_the_tenants_version(): void
    {
        $this->fakeDns();
        $this->receiver();
        $tenant = $this->tenant();
        $this->key($tenant);
        [$endpoint] = $this->endpoint($tenant);
        config(['platform.current_version' => '2027-01-04']);

        $event = resolve(EventEmitter::class)->emit($tenant->refresh(), 'live', ApiEventType::EstimateCompleted, ['id' => 'est_1']);

        $this->assertSame('2026-10-05', $event->body()['api_version']);
        $this->assertSame('2026-10-05', $this->deliveredAt('api_version'));
        $this->assertSame('2026-10-05', $this->deliveredHeader('Hometown-Version'));
        $this->assertSame('2026-10-05', $endpoint->api_version?->format('Y-m-d'));
    }
}
