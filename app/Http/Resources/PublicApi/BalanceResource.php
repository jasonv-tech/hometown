<?php

declare(strict_types=1);

namespace App\Http\Resources\PublicApi;

use App\Models\Platform\BillingCustomer;
use App\Models\Platform\CreditLot;
use Illuminate\Database\Eloquent\Builder;

/** Live credits available now and the lots they sit in, soonest to expire first. */
final class BalanceResource
{
    /** @return array{object: string, available: int, lots: list<array{credits_total: int, credits_remaining: int, expires_at: string|null, source: string}>} */
    public static function of(BillingCustomer $customer): array
    {
        $available = 0;
        $lots = [];
        $rows = CreditLot::query()->where('billing_customer_id', $customer->id)->where('environment', 'live')->where('credits_remaining', '>', 0)
            ->where(static fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->oldest('expires_at')->get();
        foreach ($rows as $lot) {
            $available += $lot->credits_remaining;
            $lots[] = ['credits_total' => $lot->credits_total, 'credits_remaining' => $lot->credits_remaining, 'expires_at' => $lot->expires_at?->toIso8601String(), 'source' => (string) $lot->source];
        }

        return ['object' => 'balance', 'available' => $available, 'lots' => $lots];
    }
}
