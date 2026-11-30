<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Async;

use App\Jobs\Platform\RunApiEstimateJob;
use App\Models\Platform\ApiEstimate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** The job carries its tenant: whatever tenant the worker's container holds from an earlier job, it finishes the right estimate. */
final class AsyncJobTenantExplicitTest extends TestCase
{
    use AsyncHelpers;
    use PlatformHelpers;
    use RefreshDatabase;

    public function test_the_job_finishes_its_own_tenants_estimate_with_another_tenant_bound(): void
    {
        $this->setUpPlatform();
        $this->fakeQueue();
        $this->estimator();
        $mine = $this->tenant();
        [, $secret] = $this->key($mine);
        $this->fund($mine, 100);
        $id = $this->str($this->estimate($secret, ['mode' => 'async'])->json('id'));

        $this->app->instance('platform.tenant', $this->tenant(['name' => 'Someone Else']));
        $this->runQueuedEstimate();

        $this->assertSame('priced', ApiEstimate::withoutGlobalScopes()->where('public_id', $id)->value('status'));
        $this->assertSame(90, $mine->creditBalance());
    }

    public function test_a_job_naming_another_tenant_touches_nothing_and_gives_the_hold_back(): void
    {
        $this->setUpPlatform();
        $this->fakeQueue();
        $this->estimator();
        $mine = $this->tenant();
        [, $secret] = $this->key($mine);
        $this->fund($mine, 100);
        $id = $this->str($this->estimate($secret, ['mode' => 'async'])->json('id'));
        $estimate = ApiEstimate::withoutGlobalScopes()->where('public_id', $id)->firstOrFail();
        $queued = $this->queuedEstimate();

        $forged = new RunApiEstimateJob($this->tenant()->id, $estimate->id, $queued->holdId);
        app()->call($forged->handle(...));

        $this->assertSame('processing', $estimate->refresh()->status);
        $this->assertSame([], $this->asked()->asked);
        $this->assertSame(100, $mine->creditBalance());
    }
}
