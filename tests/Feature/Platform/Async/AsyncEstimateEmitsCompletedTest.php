<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Async;

use App\Models\Platform\ApiEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\Feature\Platform\Webhooks\WebhookHelpers;
use Tests\TestCase;

/** An async estimate that finishes sends estimate.completed with the estimate as the API returns it; one that fails, estimate.failed. */
final class AsyncEstimateEmitsCompletedTest extends TestCase
{
    use AsyncHelpers;
    use PlatformHelpers;
    use RefreshDatabase;
    use WebhookHelpers;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeDns();
        $this->receiver();
        $this->setUpPlatform();
    }

    public function test_completed_carries_the_estimate_a_get_returns(): void
    {
        $this->estimator();
        $tenant = $this->tenant();
        [, $secret] = $this->key($tenant);
        $this->fund($tenant, 100);
        $this->endpoint($tenant);

        $id = $this->str($this->estimate($secret, ['mode' => 'async'])->assertStatus(202)->json('id'));

        $this->assertCount(1, $this->received);
        $this->assertSame('estimate.completed', $this->deliveredAt('type'));
        $this->assertSame($this->api('GET', "estimates/{$id}", $secret)->json(), $this->deliveredAt('data.object'));
    }

    public function test_failed_carries_the_error_and_a_sync_estimate_sends_nothing(): void
    {
        $tenant = $this->tenant();
        [, $secret] = $this->key($tenant);
        $this->fund($tenant, 100);
        $this->endpoint($tenant);

        $this->estimator();
        $this->estimate($secret)->assertOk();
        $this->assertSame([], $this->received, 'sync answers in the response; no event');

        $this->estimator('failed');
        $id = $this->str($this->estimate($secret, ['mode' => 'async'])->json('id'));
        $this->assertSame(['estimate.failed', $id, 'model_unavailable'], [$this->deliveredAt('type'), $this->deliveredAt('data.object.id'), $this->deliveredAt('data.object.error.code')]);
    }

    public function test_deleting_the_estimate_deletes_its_events(): void
    {
        $this->estimator();
        $tenant = $this->tenant();
        [, $secret] = $this->key($tenant);
        $this->fund($tenant, 100);
        $this->endpoint($tenant);
        $id = $this->str($this->estimate($secret, ['mode' => 'async'])->json('id'));
        $this->assertSame(1, ApiEvent::query()->where('subject_id', $id)->count());

        $this->api('DELETE', "estimates/{$id}", $secret)->assertNoContent();

        $this->assertSame(0, ApiEvent::query()->where('subject_id', $id)->count());
    }
}
