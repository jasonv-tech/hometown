<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Contracts\Billing\BillingGatewayContract;
use App\Domain\Billing\TopUpDeclined;
use App\Domain\Credits\PricingCatalog;
use App\Mail\Platform\TopUpDeclinedMail;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use App\Models\Platform\BillingCustomer;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Buys the customer's chosen pack with the saved card when the live balance falls under its threshold.
 * The charge is an invoice like any other, so the credits come from invoice.paid. One top-up at a time:
 * none starts while the last is unpaid, and a declined card pauses them until a new card is saved.
 */
final readonly class ChargeAutoTopUpAction
{
    /** A top-up whose charge never came back is retried after this long, with the same idempotency key. */
    private const int STALE_MINUTES = 30;

    public function __construct(private BillingGatewayContract $gateway, private PricingCatalog $catalog) {}

    /** The invoice id charged, or null when nothing was due or allowed. */
    public function execute(BillingCustomer $customer): ?string
    {
        $pack = $customer->auto_topup_pack;
        $stripeId = $customer->stripe_customer_id;
        if ($customer->auto_topup_threshold === null || ! is_string($pack) || ! $this->catalog->isPack($pack) || ! $customer->card_on_file || ! is_string($stripeId) || $stripeId === '') {
            return null;
        }

        $started = $this->claim($customer);
        if (! $started instanceof CarbonInterface) {
            return null;
        }

        try {
            $invoice = $this->gateway->chargeTopUp($stripeId, $pack, ['billing_customer_id' => (string) $customer->id], 'auto-topup-'.$customer->id.'-'.$started->getTimestamp());
        } catch (TopUpDeclined $declined) {
            $this->pause($customer, $pack, $declined);

            return null;
        } catch (Throwable $throwable) {
            Log::channel('billing')->warning('Automatic top-up did not reach Stripe', ['billing_customer_id' => $customer->id, 'error' => $throwable->getMessage()]);

            return null;
        }

        $customer->forceFill(['auto_topup_invoice_id' => $invoice])->save();
        $this->note($customer, 'auto_topup_charged', ['pack' => $pack, 'invoice' => $invoice]);

        return $invoice;
    }

    /**
     * Under the customer's lock: the moment this top-up started, or null when the balance is above the
     * threshold, top-ups are paused, or one is still on its way.
     */
    private function claim(BillingCustomer $customer): ?CarbonInterface
    {
        return DB::transaction(function () use ($customer): ?CarbonInterface {
            $locked = BillingCustomer::query()->lockForUpdate()->findOrFail($customer->id);
            $started = $locked->auto_topup_started_at;
            $running = $started !== null && $started->greaterThan(now()->subMinutes(self::STALE_MINUTES));
            if ($locked->auto_topup_paused_at !== null || $locked->auto_topup_invoice_id !== null || $running
                || $locked->balance() >= (int) $locked->auto_topup_threshold) {
                return null;
            }

            $started ??= now();
            $locked->forceFill(['auto_topup_started_at' => $started])->save();

            return $started;
        });
    }

    private function pause(BillingCustomer $customer, string $pack, TopUpDeclined $declined): void
    {
        $customer->forceFill(['auto_topup_invoice_id' => null, 'auto_topup_started_at' => null, 'auto_topup_paused_at' => now()])->save();
        $this->note($customer, 'auto_topup_failed', ['pack' => $pack, 'invoice' => $declined->invoiceId]);
        $tenant = $customer->tenant();
        if ($tenant instanceof ApiTenant && is_string($customer->email) && $customer->email !== '') {
            Mail::to($customer->email)->queue(new TopUpDeclinedMail($tenant, $customer->balance()));
        }
    }

    /** @param array<string, string> $details */
    private function note(BillingCustomer $customer, string $event, array $details): void
    {
        $tenant = $customer->tenant();
        if ($tenant instanceof ApiTenant) {
            ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => $event, 'details' => $details]);
        }
    }
}
