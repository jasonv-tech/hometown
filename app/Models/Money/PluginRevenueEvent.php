<?php

declare(strict_types=1);

namespace App\Models\Money;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * A sale or refund of a developer's plugin, once per source event, with what the store kept.
 *
 * @property int $plugin_id
 * @property int $developer_account_id
 * @property string $source
 * @property string $source_ref
 * @property string $kind
 * @property int $gross_cents
 * @property int $store_fee_cents
 * @property string $currency
 * @property Carbon $occurred_at
 */
class PluginRevenueEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['plugin_id', 'developer_account_id', 'source', 'source_ref', 'kind', 'gross_cents', 'store_fee_cents', 'currency', 'occurred_at'];

    #[Override]
    protected function casts(): array
    {
        return ['gross_cents' => 'integer', 'store_fee_cents' => 'integer', 'occurred_at' => 'datetime'];
    }
}
