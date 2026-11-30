<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Entitlements\EntitlementWriter;
use App\Enums\Entitlements\EntitlementSource;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Promotional grant: give users a free month (or N days) of the Workforce (Tier 2) subscription to seed the user base.
 * More in docs/internal/audit/GrantFreeWorkforce.md.
 */
class GrantFreeWorkforce extends Command
{
    protected $signature = 'workforce:grant-free {--days=30 : Free days} {--new-only : Skip users who already have a grant} {--dry : Report only}';

    protected $description = 'Grant all users a free month of Workforce (Tier 2), auto-expiring';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $dry = (bool) $this->option('dry');
        $until = now()->addDays($days);

        $q = User::query();
        if ($this->option('new-only')) {
            $q->whereNull('app_tier2_free_until');
        }

        $count = (clone $q)->count();
        if ($dry) {
            $this->info("[dry] Would grant {$days} days of Workforce (until {$until->toDateString()}) to {$count} users.");

            return self::SUCCESS;
        }

        // Never touches the paid rows: the grant is the team's, one row per user.
        $rights = resolve(EntitlementWriter::class);
        $q->eachById(static function (User $user) use ($rights, $until): void {
            $user->forceFill(['app_tier2_free_until' => $until])->saveQuietly();
            $rights->grant($user, 'bundle.workforce', EntitlementSource::Admin, 'admin:grant-free:'.$user->id, $until);
        });

        $this->info("Granted {$days} days of Workforce (until {$until->toDateString()}) to {$count} users.");

        return self::SUCCESS;
    }
}
