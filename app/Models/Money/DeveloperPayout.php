<?php

declare(strict_types=1);

namespace App\Models\Money;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * One month of a developer's sales: the gross, what refunds and stores took, Hometown's share and what is
 * paid, carried to the next month under $100.
 *
 * @property int $id
 * @property int $developer_account_id
 * @property Carbon $period_start
 * @property Carbon $period_end
 * @property int $gross_cents
 * @property int $refunds_cents
 * @property int $store_fees_cents
 * @property int $share_bps
 * @property int $net_cents
 * @property int $amount_cents
 * @property string $currency
 * @property string $status
 * @property string|null $stripe_transfer_id
 * @property string|null $statement_path
 * @property Carbon|null $paid_at
 */
class DeveloperPayout extends Model
{
    protected $fillable = [
        'developer_account_id', 'period_start', 'period_end', 'gross_cents', 'refunds_cents', 'store_fees_cents', 'share_bps',
        'net_cents', 'amount_cents', 'currency', 'status', 'stripe_transfer_id', 'statement_path', 'paid_at',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'period_start' => 'date', 'period_end' => 'date', 'gross_cents' => 'integer', 'refunds_cents' => 'integer', 'store_fees_cents' => 'integer',
            'share_bps' => 'integer', 'net_cents' => 'integer', 'amount_cents' => 'integer', 'paid_at' => 'datetime',
        ];
    }
}
