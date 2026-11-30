<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Jobs\Billing\ExpireCreditLotsJob;
use App\Jobs\Billing\PushMeterBatchJob;
use App\Jobs\Billing\ReconcileMeterJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/** The scheduler's billing commands queue their job on the billing queue and exit 0. */
final class BillingCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_command_queues_its_job_and_succeeds(): void
    {
        Queue::fake();

        $this->assertSame(0, Artisan::call('billing:push-meter'));
        $this->assertSame(0, Artisan::call('billing:reconcile', ['day' => '2026-10-10']));
        $this->assertSame(0, Artisan::call('credits:expire-lots'));
        $this->assertSame(0, Artisan::call('billing:reconcile-ledger'));
        $this->assertSame(0, Artisan::call('credits:grant-free-live'));

        Queue::assertPushedOn('billing', PushMeterBatchJob::class);
        Queue::assertPushedOn('billing', ReconcileMeterJob::class, static fn (ReconcileMeterJob $job): bool => $job->day === '2026-10-10');
        Queue::assertPushedOn('billing', ExpireCreditLotsJob::class);
    }
}
