<?php

declare(strict_types=1);

namespace App\Actions\Credits;

use App\Models\Platform\ApiTenant;
use App\Models\Platform\BillingCustomer;
use App\Models\Platform\CreditLot;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * Free live: an account opened from the portal gets 1,000 live credits each month once it has a
 * verified email, a phone and a card on file, the same gate as a live key. The credits last until
 * the month ends in the account's time zone and come once per account and month.
 */
final readonly class GrantFreeLiveCreditsAction
{
    public function __construct(private GrantCreditsAction $grant) {}

    /** This month's lot, made now if the account qualifies and has none; null when it does not qualify. */
    public function execute(ApiTenant $tenant): ?CreditLot
    {
        $credits = config()->integer('platform.free_live.monthly_credits');
        $owner = $tenant->owner;
        if ($credits <= 0 || ! $tenant->selfServe() || ! $tenant->isActive() || ! $owner instanceof User || $tenant->liveKeyBlocker($owner) !== null) {
            return null;
        }

        $zone = is_string($tenant->timezone) && $tenant->timezone !== '' ? $tenant->timezone : 'UTC';
        $now = Date::now($zone);
        $month = $now->format('Y-m');
        $customer = BillingCustomer::forTenant($tenant);
        $expiresAt = $now->copy()->addMonthNoOverflow()->startOfMonth()->utc();

        return DB::transaction(function () use ($tenant, $customer, $credits, $expiresAt, $month): CreditLot {
            // Under the customer's lock, so the monthly run and a new live key never both grant.
            BillingCustomer::query()->whereKey($customer->id)->lockForUpdate()->first();

            return CreditLot::query()->where('billing_customer_id', $customer->id)->where('source', 'free_live')->where('source_ref', $month)->first()
                ?? $this->grant->execute($tenant, $credits, $expiresAt, 'free_live', $month, 'Free monthly credits, '.$month, kind: 'promotional');
        });
    }
}
