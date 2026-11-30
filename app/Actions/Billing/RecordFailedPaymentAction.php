<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\Platform\ApiTenantStatus;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use App\Models\Platform\BillingCustomer;
use App\Support\StripeValue;
use Illuminate\Support\Facades\Log;

/**
 * A failed invoice marks the account past due without cutting it off; the third failed invoice in 14 days
 * suspends it.
 */
final readonly class RecordFailedPaymentAction
{
    /**
     * A failed invoice, counted once however many times Stripe retries it. A declined automatic top-up
     * is voided and paused by ChargeAutoTopUpAction instead, and leaves the account as it is.
     *
     * @param  array<mixed>  $invoice  Stripe's invoice.payment_failed object
     */
    public function execute(array $invoice): void
    {
        $tenant = BillingCustomer::tenantBilledBy($invoice);
        $metadata = is_array($invoice['metadata'] ?? null) ? $invoice['metadata'] : [];
        if (! $tenant instanceof ApiTenant || ($metadata['top_up'] ?? null) === '1') {
            return;
        }

        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'payment_failed', 'details' => ['invoice' => StripeValue::text($invoice['id'] ?? null)]]);
        $window = config()->integer('platform.billing.past_due_window_days', 14);
        $limit = config()->integer('platform.billing.past_due_failures_before_suspend', 3);
        $failures = ApiTenantEvent::query()->where('api_tenant_id', $tenant->id)->where('event', 'payment_failed')->where('created_at', '>=', now()->subDays($window))
            ->get(['details'])->map(static fn (ApiTenantEvent $failed): mixed => data_get($failed->details, 'invoice'))->unique()->count();

        if ($failures >= $limit) {
            $tenant->forceFill(['status' => ApiTenantStatus::Suspended])->save();
            ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'suspended', 'details' => ['via' => 'payment_failed', 'failures' => $failures]]);
            Log::channel('billing')->warning('Tenant suspended after failed payments', ['tenant' => $tenant->public_id, 'failures' => $failures]);
        } elseif ($tenant->status === ApiTenantStatus::Active) {
            $tenant->forceFill(['status' => ApiTenantStatus::PastDue])->save();
        }
    }
}
