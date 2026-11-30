<?php

declare(strict_types=1);

namespace App\Console\Commands\Billing;

use App\Actions\Ops\AlertOpsAction;
use App\Jobs\Billing\MirrorCreditGrantJob;
use App\Mail\Ops\OpsAlertMail;
use App\Models\Platform\CreditLot;
use Illuminate\Console\Command;
use Illuminate\Foundation\Bus\PendingDispatch;

/**
 * billing:mirror-grants: queues again every live lot that should be a Stripe Credit Grant and is not,
 * and tells the team about one still missing after an hour, before an invoice bills those credits.
 */
final class MirrorCreditGrants extends Command
{
    private const int WAIT_MINUTES = 10;

    private const int ALERT_MINUTES = 60;

    protected $signature = 'billing:mirror-grants';

    protected $description = 'Send to Stripe the credit lots that have no Credit Grant yet';

    public function handle(AlertOpsAction $alert): int
    {
        $lots = CreditLot::query()->missingFromStripe()->where('created_at', '<', now()->subMinutes(self::WAIT_MINUTES))->orderBy('id')->limit(500)->get(['id', 'created_at']);
        $lots->each(static fn (CreditLot $lot): PendingDispatch => dispatch(new MirrorCreditGrantJob($lot->id)));

        $late = $lots->filter(static fn (CreditLot $lot): bool => $lot->created_at < now()->subMinutes(self::ALERT_MINUTES))
            ->map(static fn (CreditLot $lot): int => $lot->id)->all();
        if ($late !== []) {
            $alert->execute('[billing] credit lots still missing their Stripe Credit Grant', ['lots' => $late], new OpsAlertMail(
                'Credit lots without a Stripe Credit Grant',
                ['Lots '.implode(', ', $late).' have had no Credit Grant in Stripe for over an hour, so the metered price may bill those credits.', 'Look at the billing log for the error; billing:mirror-grants keeps retrying every ten minutes.'],
            ));
        }

        $this->info("Queued {$lots->count()} lots.");

        return self::SUCCESS;
    }
}
