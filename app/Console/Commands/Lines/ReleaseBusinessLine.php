<?php

declare(strict_types=1);

namespace App\Console\Commands\Lines;

use App\Models\AppPhoneSetting;
use App\Services\Telnyx\TelnyxService;
use App\Support\Typed;
use Illuminate\Console\Command;

/** Gives an account's business line back to Telnyx, so it stops being paid every month (a robot's, a closed business'). */
final class ReleaseBusinessLine extends Command
{
    protected $signature = 'lines:release {user : The account whose line is released} {--dry : Say which line and release nothing}';

    protected $description = "Give an account's business line back to Telnyx";

    public function handle(TelnyxService $telnyx): int
    {
        $line = AppPhoneSetting::query()->where('user_id', Typed::int($this->argument('user')))->first();
        if ($line === null || $line->telnyx_number === null) {
            $this->info('That account has no line.');

            return self::SUCCESS;
        }

        $this->line("Line {$line->telnyx_number}: {$line->status}, {$line->inbound_count} texts in, {$line->outbound_count} out.");
        if (Typed::given($this->option('dry'))) {
            return self::SUCCESS;
        }

        if (! $telnyx->releaseNumber($line)) {
            $this->error('Telnyx did not release it; the log has why.');

            return self::FAILURE;
        }

        $this->info('Released.');

        return self::SUCCESS;
    }
}
