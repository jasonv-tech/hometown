<?php

declare(strict_types=1);

namespace App\Console\Commands\Offer;

use App\Actions\Entitlements\ListWhoLosesAccessAction;
use App\Support\Offer;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/** How many pros keep Workforce, keep Pro or go to the free features when the giveaway ends. */
final class OfferCutoverReport extends Command
{
    protected $signature = 'offer:cutover-report';

    protected $description = 'Count what pros keep when the giveaway ends';

    public function handle(ListWhoLosesAccessAction $fates): int
    {
        $counts = array_count_values(array_column($fates->execute(), 'keeps')) + ['workforce' => 0, 'pro' => 0, 'free' => 0];
        $ends = Offer::freeUntil();
        $this->info($ends instanceof CarbonImmutable ? 'The giveaway ends on '.$ends->toDateString().'.' : 'No giveaway is set.');
        $this->table(['keeps', 'pros'], [['workforce', (string) $counts['workforce']], ['pro', (string) $counts['pro']], ['free features only', (string) $counts['free']]]);

        return self::SUCCESS;
    }
}
