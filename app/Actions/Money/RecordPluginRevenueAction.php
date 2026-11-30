<?php

declare(strict_types=1);

namespace App\Actions\Money;

use App\Models\Money\PluginRevenueEvent;
use App\Models\Store\Plugin;
use DateTimeInterface;

/** A sale or refund of a developer's plugin, recorded once per source event; Hometown's own plugins are not. */
final readonly class RecordPluginRevenueAction
{
    public function execute(Plugin $plugin, string $source, string $sourceRef, string $kind, int $grossCents, int $storeFeeCents, string $currency, DateTimeInterface $at): ?PluginRevenueEvent
    {
        if ($plugin->developer_account_id === null || $plugin->is_first_party) {
            return null;
        }

        return PluginRevenueEvent::query()->firstOrCreate(['source' => $source, 'source_ref' => $sourceRef, 'kind' => $kind], [
            'plugin_id' => $plugin->id, 'developer_account_id' => $plugin->developer_account_id, 'gross_cents' => $grossCents,
            'store_fee_cents' => $storeFeeCents, 'currency' => strtoupper($currency), 'occurred_at' => $at,
        ]);
    }
}
