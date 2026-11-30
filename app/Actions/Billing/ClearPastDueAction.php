<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\Platform\ApiTenantStatus;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use App\Models\Platform\BillingCustomer;
use App\Support\StripeValue;

/** What a paid invoice does to an account that payments had left past due or suspended. */
final readonly class ClearPastDueAction
{
    /**
     * A paid invoice clears a past-due account, and lifts a suspension that failed payments caused;
     * a suspension the team made stays.
     *
     * @param  array<mixed>  $invoice  Stripe's invoice.paid object
     */
    public function execute(array $invoice): void
    {
        $tenant = BillingCustomer::tenantBilledBy($invoice);
        if (! $tenant instanceof ApiTenant || ($tenant->status !== ApiTenantStatus::PastDue && $tenant->status !== ApiTenantStatus::Suspended)) {
            return;
        }

        if ($tenant->status === ApiTenantStatus::Suspended) {
            $last = ApiTenantEvent::query()->where('api_tenant_id', $tenant->id)->where('event', 'suspended')->latest('id')->first();
            if (data_get($last?->details, 'via') !== 'payment_failed') {
                return;
            }
        }

        $tenant->forceFill(['status' => ApiTenantStatus::Active])->save();
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'activated', 'details' => ['via' => 'invoice_paid', 'invoice' => StripeValue::text($invoice['id'] ?? null)]]);
    }
}
