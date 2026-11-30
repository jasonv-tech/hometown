<?php

declare(strict_types=1);

namespace App\Console\Commands\Billing;

use App\Domain\Credits\PricingCatalog;
use App\Services\Billing\StripeCatalogSeeder;
use Illuminate\Console\Command;

/** billing:seed-stripe: the meters, products and prices in Stripe, made once; prints the ids for the environment. */
final class SeedStripe extends Command
{
    protected $signature = 'billing:seed-stripe {--live : Allow a live key; without it only a test key is used}';

    protected $description = 'Create the Estimate API meters, products and prices in Stripe (idempotent)';

    public function handle(PricingCatalog $catalog): int
    {
        $key = (string) config('stripe.platform_secret');
        if (str_starts_with($key, 'sk_live_') || str_starts_with($key, 'rk_live_')) {
            if (! $this->option('live')) {
                $this->error('STRIPE_SECRET is a live key. Pass --live to seed the live catalog, and only with the list prices decided.');

                return self::FAILURE;
            }
        }

        $seeder = new StripeCatalogSeeder(
            StripeCatalogSeeder::client($key, (string) config('stripe.api_base')),
            $catalog,
            (string) config('stripe.billing.meter_event_name'),
            (string) config('stripe.billing.records_meter_event_name'),
        );
        foreach ($seeder->seed() as $name => $value) {
            $this->line("{$name}={$value}");
        }

        return self::SUCCESS;
    }
}
