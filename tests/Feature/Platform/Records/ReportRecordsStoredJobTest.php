<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Records;

use App\Contracts\Billing\BillingGatewayContract;
use App\Enums\Platform\ApiKeyEnvironment;
use App\Jobs\Platform\RecordsMeterNotSent;
use App\Jobs\Platform\ReportRecordsStoredJob;
use App\Mail\Ops\OpsAlertMail;
use App\Models\Platform\ApiSubscription;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use App\Models\Platform\BillingCustomer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\Support\FakeBillingGateway;
use Tests\TestCase;

/** Each night the live count of every add-on tenant is reported with the highest of its billing period, the figure the add-on bills. */
final class ReportRecordsStoredJobTest extends TestCase
{
    use PlatformHelpers;
    use RecordsHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
    }

    public function test_it_counts_live_rows_of_add_on_tenants_for_the_day_before(): void
    {
        $this->travelTo(Date::parse('2026-11-05 00:15', 'UTC'));
        [$tenant, $live] = $this->recordsTenant();
        [, $test] = $this->key($tenant, ApiKeyEnvironment::Test);
        $this->createCustomer($live)->assertCreated();
        $this->putRecord($live, 'jobs', 'a', [], 1)->assertCreated();
        $this->putRecord($test, 'jobs', 'a', [], 1)->assertCreated();
        $without = $this->tenant();

        $this->runJob();

        $this->assertSame(['day' => '2026-11-04', 'count' => 2, 'period_max' => 2], $this->lastReport($tenant));
        $this->assertNull($this->lastReport($without));
    }

    public function test_the_highest_count_lasts_the_billing_period_not_the_calendar_month(): void
    {
        $this->travelTo(Date::parse('2026-10-30 00:15', 'UTC'));
        [$tenant, $secret] = $this->recordsTenant();
        $subscription = $this->recordsSubscription($tenant, '2026-10-15');
        foreach (['a', 'b', 'c'] as $id) {
            $this->putRecord($secret, 'jobs', $id, [], 1)->assertCreated();
        }

        $this->runJob();
        $this->travelTo(Date::parse('2026-11-02 00:15', 'UTC'));
        $this->api('DELETE', 'records/jobs/c', $secret)->assertNoContent();
        $this->runJob();
        $this->assertSame(['day' => '2026-11-01', 'count' => 2, 'period_max' => 3], $this->lastReport($tenant), 'November 1 is still the period that began October 15');

        $subscription->forceFill(['current_period_start' => Date::parse('2026-11-15', 'UTC')])->save();
        $this->travelTo(Date::parse('2026-11-16 00:15', 'UTC'));
        $this->api('DELETE', 'records/jobs/b', $secret)->assertNoContent();
        $this->runJob();

        $this->assertSame(['day' => '2026-11-15', 'count' => 1, 'period_max' => 1], $this->lastReport($tenant));
    }

    public function test_a_day_is_reported_once_however_often_the_job_runs(): void
    {
        $this->travelTo(Date::parse('2026-10-30 00:15', 'UTC'));
        [$tenant] = $this->recordsTenant();

        $this->runJob();
        $this->runJob();

        $this->assertSame(1, ApiTenantEvent::query()->where('api_tenant_id', $tenant->id)->where('event', 'records_stored')->count());
    }

    public function test_the_meter_takes_the_count_given_when_it_is_the_highest(): void
    {
        $this->travelTo(Date::parse('2026-10-20 00:15', 'UTC'));
        [$tenant] = $this->recordsTenant();
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'records_stored', 'details' => ['day' => '2026-10-10', 'count' => 7]]);
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'records_stored', 'details' => ['day' => '2026-09-30', 'count' => 50]]);
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'records_exported', 'details' => ['day' => '2026-10-11', 'count' => 90]]);
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'records_stored', 'details' => ['day' => '2026-10-12', 'count' => 'many']]);
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'records_stored', 'details' => null]);
        $since = Date::parse('2026-10-01', 'UTC');

        $this->assertSame(7, $tenant->highestRecordsReportedSince($since, 5));
        $this->assertSame(9, $tenant->highestRecordsReportedSince($since, 9));
        $this->assertSame(5, $this->tenant()->highestRecordsReportedSince($since, 5));
    }

    public function test_a_day_stripe_did_not_take_fails_the_job_and_the_team_hears_when_it_gives_up(): void
    {
        Mail::fake();
        config(['ops.alert_email' => 'ops@example.test']);
        $stripe = new FakeBillingGateway;
        $stripe->meterDown = true;

        $this->app->instance(BillingGatewayContract::class, $stripe);
        [$tenant] = $this->recordsTenant();
        BillingCustomer::forTenant($tenant)->forceFill(['stripe_customer_id' => 'cus_records'])->save();
        $job = new ReportRecordsStoredJob;

        $this->assertThrows(fn () => app()->call($job->handle(...)), RecordsMeterNotSent::class);
        $job->failed(new RecordsMeterNotSent([$tenant->public_id]));

        Mail::assertSent(OpsAlertMail::class, static fn (OpsAlertMail $mail): bool => str_contains($mail->lines[0] ?? '', $tenant->public_id));
    }

    private function runJob(): void
    {
        app()->call((new ReportRecordsStoredJob)->handle(...));
    }

    /** @return array<array-key, mixed>|null */
    private function lastReport(ApiTenant $tenant): ?array
    {
        $event = ApiTenantEvent::query()->where('api_tenant_id', $tenant->id)->where('event', 'records_stored')->latest('id')->first();

        return $event === null ? null : (array) $event->details;
    }

    private function recordsSubscription(ApiTenant $tenant, string $start): ApiSubscription
    {
        return ApiSubscription::query()->withoutGlobalScopes()->create([
            'api_tenant_id' => $tenant->id, 'billing_customer_id' => BillingCustomer::forTenant($tenant)->id,
            'stripe_subscription_id' => 'sub_records_'.$tenant->id, 'plan' => 'records_addon', 'status' => 'active',
            'current_period_start' => Date::parse($start, 'UTC'), 'included_credits' => 0,
        ]);
    }
}
