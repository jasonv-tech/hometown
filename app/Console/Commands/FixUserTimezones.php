<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Timezone;
use Illuminate\Console\Command;

class FixUserTimezones extends Command
{
    protected $signature = 'users:fix-timezones {--apply : Persist changes (default is dry-run)}';

    protected $description = 'Infer each user timezone from their phone area code and correct wrong ones';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $changed = 0;
        $unresolved = 0;

        foreach (User::cursor() as $user) {
            $inferred = Timezone::fromPhone($user->phone);
            if ($inferred === null) {
                $unresolved++;

                continue;
            }

            if ($user->timezone === $inferred) {
                continue;
            }

            $this->line("user {$user->id} ({$user->phone}): {$user->timezone} -> {$inferred}");
            $changed++;

            if ($apply) {
                $user->timezone = $inferred;
                $user->saveQuietly();
            }
        }

        $this->info(($apply ? 'Updated ' : 'Would update ')."{$changed} users; {$unresolved} had no US phone to infer from.");

        return self::SUCCESS;
    }
}
