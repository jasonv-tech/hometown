<?php

declare(strict_types=1);

namespace App\Actions\Store;

use App\Actions\Credits\GrantContractorCreditsAction;
use App\Actions\Money\RecordPluginRevenueAction;
use App\Models\Platform\BillingCustomer;
use App\Models\Store\Plugin;
use App\Models\User;
use App\Support\StripeValue;
use Illuminate\Support\Facades\Date;

/**
 * A paid invoice of a pro's plugin: each line records the developer's sale, and a subscription's line (the plugin's
 * month, or its AI's) grants the credits it includes for its period, once per line, as a plan lot that ends with it.
 */
final readonly class GrantPluginPeriodCreditsAction
{
    public function __construct(private GrantContractorCreditsAction $grant, private RecordPluginRevenueAction $revenue) {}

    /**
     * How many lots it made; 0 for an invoice that is not a pro's.
     *
     * @param  array<mixed>  $invoice
     */
    public function execute(array $invoice): int
    {
        $customer = BillingCustomer::byStripeId(StripeValue::text($invoice['customer'] ?? null));
        $user = $customer?->owner_type === 'user' ? User::query()->find($customer->owner_id) : null;
        if (! $user instanceof User) {
            return 0;
        }

        $made = 0;
        foreach ((array) data_get($invoice, 'lines.data', []) as $index => $line) {
            $made += $this->creditTheLine($invoice, $line, $index, $user) ? 1 : 0;
        }

        return $made;
    }

    /**
     * A line for a plugin records its revenue, and a plugin with credits grants them for the period. Whether it did.
     *
     * @param  array<mixed>  $invoice
     */
    private function creditTheLine(array $invoice, mixed $line, int|string $index, User $user): bool
    {
        $price = StripeValue::text(data_get($line, 'pricing.price_details.price', data_get($line, 'price.id')));
        // The plugin's monthly price, its one-time price or the monthly price of its AI.
        $plugin = $price === '' ? null : Plugin::query()->where('stripe_price_id', $price)->orWhere('stripe_one_time_price_id', $price)->orWhere('stripe_ai_price_id', $price)->first();
        if (! $plugin instanceof Plugin) {
            return false;
        }

        $ref = StripeValue::text($invoice['id'] ?? null).':'.StripeValue::text(data_get($line, 'id', $index));
        $this->revenue->execute($plugin, 'stripe', $ref, 'charge', StripeValue::int(data_get($line, 'amount', 0)), 0, StripeValue::text($invoice['currency'] ?? 'usd'), now());
        // A purchase is paid once and brings no period; credits come with a month, of the plugin or of its AI.
        if ($plugin->included_credits <= 0 || $price === $plugin->stripe_one_time_price_id) {
            return false;
        }

        $end = StripeValue::int(data_get($line, 'period.end', 0));
        $this->grant->execute($user, $plugin->included_credits, 'plan', 'stripe', $ref, $end > 0 ? Date::createFromTimestamp($end) : now()->addMonth());

        return true;
    }
}
