<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Enums\Platform\ApiTenantStatus;
use App\Models\Platform\ApiSubscription;
use App\Models\Platform\ApiTenantEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Override;
use Tests\TestCase;

/** Subscriptions as Stripe holds them; a failed invoice makes an account past due, the third in 14 days suspends it, and paying clears both. */
final class SubscriptionLifecycleTest extends TestCase
{
    use BillingHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBilling();
    }

    public function test_the_records_add_on_subscription_turns_the_add_on_on_and_off(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant);
        $this->subscriptionEvent('evt_sub1', 'customer.subscription.created', $tenant->id, 'active');
        $this->deliver('evt_sub1');

        $row = ApiSubscription::query()->withoutGlobalScopes()->sole();
        $this->assertSame('records_addon', $row->plan);
        $this->assertSame('active', $row->status);
        $this->assertInstanceOf(Carbon::class, $row->current_period_end);
        $this->assertTrue($tenant->refresh()->records_addon);

        $this->subscriptionEvent('evt_sub2', 'customer.subscription.deleted', $tenant->id, 'canceled');
        $this->deliver('evt_sub2');
        $this->assertFalse($tenant->refresh()->records_addon);
        $this->assertSame('canceled', $row->refresh()->status);
    }

    public function test_an_update_that_arrives_after_the_cancellation_does_not_bring_the_add_on_back(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant);
        $this->subscriptionEvent('evt_created', 'customer.subscription.created', $tenant->id, 'active');
        $this->deliver('evt_created');
        $this->subscriptionEvent('evt_late_update', 'customer.subscription.updated', $tenant->id, 'active');
        $this->subscriptionEvent('evt_deleted', 'customer.subscription.deleted', $tenant->id, 'canceled');

        $this->deliver('evt_deleted');
        $this->deliver('evt_late_update');

        $this->assertSame('canceled', ApiSubscription::query()->withoutGlobalScopes()->sole()->status);
        $this->assertFalse($tenant->refresh()->records_addon);
    }

    public function test_past_due_then_suspended_at_the_third_failure_in_14_days_then_cleared_by_paying(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant);

        $this->failed('evt_f1', $tenant->id);
        $this->assertSame(ApiTenantStatus::PastDue, $tenant->refresh()->status);
        $this->assertTrue($tenant->isActive(), 'past due keeps the API working');

        $this->travel(15)->days();
        $this->failed('evt_f2', $tenant->id);
        $this->failed('evt_f3', $tenant->id);
        $this->assertSame(ApiTenantStatus::PastDue, $tenant->refresh()->status, 'a failure older than 14 days does not count');

        $this->failed('evt_f3_retry', $tenant->id, 'in_evt_f3');
        $this->assertSame(ApiTenantStatus::PastDue, $tenant->refresh()->status, "Stripe's retry of the same invoice is one failure");

        $this->failed('evt_f4', $tenant->id);
        $this->assertSame(ApiTenantStatus::Suspended, $tenant->refresh()->status);

        $this->paidInvoice('evt_paid', 'in_overdue', 'cus_'.$tenant->id, []);
        $this->deliver('evt_paid');
        $this->assertSame(ApiTenantStatus::Active, $tenant->refresh()->status);
    }

    public function test_paying_does_not_lift_a_suspension_the_team_made(): void
    {
        $tenant = $this->tenant(['status' => ApiTenantStatus::Suspended]);
        $this->billed($tenant);
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'suspended', 'details' => ['via' => 'admin']]);

        $this->paidInvoice('evt_paid2', 'in_x', 'cus_'.$tenant->id, [$this->line('price_2500')]);
        $this->deliver('evt_paid2');

        $this->assertSame(ApiTenantStatus::Suspended, $tenant->refresh()->status);
    }

    private function failed(string $eventId, int $tenantId, ?string $invoiceId = null): void
    {
        $this->stripe->events[$eventId] = ['id' => $eventId, 'type' => 'invoice.payment_failed', 'data' => ['object' => ['id' => $invoiceId ?? 'in_'.$eventId, 'object' => 'invoice', 'customer' => 'cus_'.$tenantId]]];
        $this->deliver($eventId);
    }

    /** The event carries the subscription as it was; Stripe now holds the latest state of the last one made. */
    private function subscriptionEvent(string $eventId, string $type, int $tenantId, string $status): void
    {
        $subscription = [
            'id' => 'sub_1', 'object' => 'subscription', 'customer' => 'cus_'.$tenantId, 'status' => $status,
            'items' => ['data' => [
                ['price' => ['id' => 'price_records'], 'current_period_start' => now()->timestamp, 'current_period_end' => now()->addMonth()->timestamp],
                ['price' => ['id' => 'price_records_metered'], 'current_period_start' => now()->timestamp, 'current_period_end' => now()->addMonth()->timestamp],
            ]],
        ];
        $this->stripe->events[$eventId] = ['id' => $eventId, 'type' => $type, 'data' => ['object' => $subscription]];
        $this->stripe->subscriptions['sub_1'] = $subscription;
    }
}
