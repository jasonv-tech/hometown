<?php

declare(strict_types=1);

namespace App\Models\Platform;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Override;

/**
 * The credits a billing customer spent in one window, as sent to Stripe's meter under an identifier
 * that never changes, so a resend counts once. Kept 13 months, past any invoice it could change.
 *
 * @property int $billing_customer_id
 * @property int $credits
 * @property string $stripe_identifier
 * @property Carbon $window_start
 * @property Carbon $window_end
 * @property Carbon|null $sent_at
 */
class MeterBatch extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    protected $fillable = ['billing_customer_id', 'window_start', 'window_end', 'credits', 'stripe_identifier', 'sent_at', 'error'];

    /** The start of the window $at falls in, aligned to the Unix epoch. */
    public static function windowStart(CarbonInterface $at): Carbon
    {
        $seconds = self::minutes() * 60;

        return Date::createFromTimestampUTC(intdiv($at->getTimestamp(), $seconds) * $seconds);
    }

    public static function windowEnd(CarbonInterface $start): Carbon
    {
        return Date::instance($start)->addMinutes(self::minutes());
    }

    /** The batch's identifier in Stripe: its customer, its window and its first charge, the same on every resend. */
    public static function identifier(int $customerId, CarbonInterface $windowStart, int $firstChargeId): string
    {
        return 'mb:'.$customerId.':'.$windowStart->getTimestamp().':'.$firstChargeId;
    }

    /** @return Builder<self> */
    public function prunable(): Builder
    {
        return self::query()->where('window_start', '<', now()->subMonths(13));
    }

    #[Override]
    protected function casts(): array
    {
        return ['credits' => 'integer', 'window_start' => 'datetime', 'window_end' => 'datetime', 'sent_at' => 'datetime'];
    }

    private static function minutes(): int
    {
        return max(1, config()->integer('platform.billing.meter_batch_minutes'));
    }
}
