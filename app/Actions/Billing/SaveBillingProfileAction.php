<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Contracts\Billing\BillingGatewayContract;
use App\Domain\Billing\TaxIdRejected;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use App\Models\Platform\BillingCustomer;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The billing profile from the dashboard: legal name, tax id, address, monthly cap and automatic top-up,
 * kept on the customer and in Stripe. A tax id that changed replaces the one Stripe holds; one Stripe
 * refuses is reported to the owner, and any other failure is left for the next Checkout to sync.
 */
final readonly class SaveBillingProfileAction
{
    public function __construct(private SyncStripeTaxProfileAction $taxProfile, private BillingGatewayContract $gateway) {}

    /**
     * @param  array{legal_name: string|null, tax_id: string|null, address: array<string, string>, country: string, monthly_cap: int|null, auto_topup_threshold: int|null, auto_topup_pack: string|null}  $profile
     *
     * @throws TaxIdRejected
     */
    public function execute(ApiTenant $tenant, array $profile, ?int $actorId, ?string $ip): BillingCustomer
    {
        $customer = BillingCustomer::forTenant($tenant);
        $stripeId = $customer->stripe_customer_id;
        if ($customer->tax_id !== $profile['tax_id'] && is_string($customer->stripe_tax_id) && is_string($stripeId)) {
            $this->gateway->removeTaxId($stripeId, $customer->stripe_tax_id);
            $customer->stripe_tax_id = null;
        }

        $customer->forceFill([
            'legal_name' => $profile['legal_name'], 'tax_id' => $profile['tax_id'], 'address' => $profile['address'], 'country' => $profile['country'],
            'monthly_cap_credits' => $profile['monthly_cap'], 'auto_topup_threshold' => $profile['auto_topup_threshold'], 'auto_topup_pack' => $profile['auto_topup_pack'],
        ])->save();
        $this->sync($customer);
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'billing_profile_saved', 'actor_user_id' => $actorId, 'ip' => $ip]);

        return $customer;
    }

    /** @throws TaxIdRejected */
    private function sync(BillingCustomer $customer): void
    {
        if ($customer->stripe_customer_id === null) {
            return;
        }

        try {
            $this->taxProfile->execute($customer);
        } catch (TaxIdRejected $rejected) {
            throw $rejected;
        } catch (Throwable $throwable) {
            Log::channel('billing')->warning('Billing profile not synced to Stripe', ['billing_customer_id' => $customer->id, 'error' => $throwable->getMessage()]);
        }
    }
}
