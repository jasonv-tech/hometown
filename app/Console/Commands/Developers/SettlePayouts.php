<?php

declare(strict_types=1);

namespace App\Console\Commands\Developers;

use App\Actions\Money\SettleDeveloperPayoutsAction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Date;

/** Pays each developer for the month before, or carries it; runs on the first of the month. */
final class SettlePayouts extends Command
{
    protected $signature = 'developers:settle-payouts {--month= : The month to settle, YYYY-MM (default: last month)}';

    protected $description = 'Settle developer payouts for a month';

    public function handle(SettleDeveloperPayoutsAction $settle): int
    {
        $month = is_string($this->option('month')) ? Date::parse($this->option('month').'-01') : null;
        $payouts = $settle->execute($month);
        $this->info(count($payouts).' developers settled.');

        return self::SUCCESS;
    }
}
