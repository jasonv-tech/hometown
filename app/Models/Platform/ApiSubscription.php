<?php

declare(strict_types=1);

namespace App\Models\Platform;

use App\Models\Concerns\BelongsToBillingCustomer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * A tenant's Stripe subscription: the api_business plan or the Records add-on. Stripe owns it;
 * this row is what its last event said.
 *
 * @property string $public_id
 * @property string $stripe_subscription_id
 * @property string $plan
 * @property string $status
 * @property int $included_credits
 * @property Carbon|null $current_period_start
 * @property Carbon|null $current_period_end
 */
class ApiSubscription extends Model
{
    use BelongsToApiTenant;
    use BelongsToBillingCustomer;

    protected $fillable = ['public_id', 'api_tenant_id', 'billing_customer_id', 'stripe_subscription_id', 'plan', 'status', 'current_period_start', 'current_period_end', 'included_credits', 'cancel_at'];

    #[Override]
    protected static function booted(): void
    {
        static::creating(static function (self $subscription): void {
            $subscription->public_id ??= 'sub_'.Str::ulid();
        });
    }

    #[Override]
    protected function casts(): array
    {
        return ['included_credits' => 'integer', 'current_period_start' => 'datetime', 'current_period_end' => 'datetime', 'cancel_at' => 'datetime'];
    }
}
