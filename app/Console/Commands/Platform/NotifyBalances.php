<?php

declare(strict_types=1);

namespace App\Console\Commands\Platform;

use App\Actions\Platform\EventEmitter;
use App\Enums\Platform\ApiEventType;
use App\Enums\Platform\ApiTenantStatus;
use App\Http\Resources\PublicApi\BalanceResource;
use App\Mail\Platform\BalanceLowMail;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\BillingCustomer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Hourly: a tenant whose live credits fall to 20 % of what its lots in force held hears it once, by email
 * and credits.low; at zero, once more with credits.exhausted. The notice resets when credits are added.
 */
final class NotifyBalances extends Command
{
    protected $signature = 'platform:notify-balances';

    protected $description = 'Tell tenants when their live credits run low or out';

    public function handle(EventEmitter $events): int
    {
        $ratio = (float) config('platform.billing.low_balance_ratio');
        $sent = 0;
        ApiTenant::query()->where('status', ApiTenantStatus::Active)->whereNotNull('billing_customer_id')->each(function (ApiTenant $tenant) use ($events, $ratio, &$sent): void {
            $customer = BillingCustomer::forTenant($tenant);
            ['remaining' => $remaining, 'granted' => $granted] = $customer->standing();
            $state = match (true) {
                $granted === 0 => null,
                $remaining === 0 => 'exhausted',
                $remaining <= $granted * $ratio => 'low',
                default => null,
            };
            $settings = (array) $tenant->settings;
            $noticed = $settings['balance_notice'] ?? null;
            if ($state === $noticed || ($state === 'low' && $noticed === 'exhausted')) {
                return;
            }

            $tenant->forceFill(['settings' => [...$settings, 'balance_notice' => $state]])->save();
            if ($state === null) {
                return;
            }

            $events->emit($tenant, 'live', $state === 'exhausted' ? ApiEventType::CreditsExhausted : ApiEventType::CreditsLow, BalanceResource::of($customer));
            $to = is_string($tenant->billing_email) && $tenant->billing_email !== '' ? $tenant->billing_email : $tenant->owner?->email;
            if (is_string($to) && $to !== '') {
                Mail::to($to)->queue(new BalanceLowMail($tenant, $remaining, $state === 'exhausted'));
            }

            $sent++;
        });
        $this->info("Sent {$sent} balance notices.");

        return self::SUCCESS;
    }
}
