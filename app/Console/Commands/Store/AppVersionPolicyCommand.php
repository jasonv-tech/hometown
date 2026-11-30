<?php

declare(strict_types=1);

namespace App\Console\Commands\Store;

use App\Models\Store\AppVersionPolicy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;

/** Shows or changes a platform's oldest served and newest app versions, and the grace before an update is required. */
final class AppVersionPolicyCommand extends Command
{
    protected $signature = 'app:version-policy {platform : ios or android} {--min= : Oldest version still served} {--latest= : Newest version in the store} {--grace= : Date until older versions still work}';

    protected $description = "Show or change a platform's app version policy";

    public function handle(): int
    {
        $platform = (string) $this->argument('platform');
        $policy = AppVersionPolicy::query()->where('platform', $platform)->first();
        if (! $policy instanceof AppVersionPolicy) {
            $this->error("There is no policy for {$platform}. Run the AppVersionPolicySeeder first.");

            return self::FAILURE;
        }

        $changes = array_filter([
            'min_supported' => $this->option('min'),
            'latest' => $this->option('latest'),
            'grace_until' => is_string($this->option('grace')) ? Date::parse($this->option('grace'))->endOfDay() : null,
        ], static fn (mixed $value): bool => $value !== null);
        if ($changes !== []) {
            $policy->forceFill($changes)->save();
            Cache::forget('app-version-policy:'.$platform);
        }

        $this->table(['platform', 'oldest served', 'newest', 'grace until'], [[$policy->platform, $policy->min_supported, $policy->latest, $policy->grace_until?->toDateString() ?? '-']]);

        return self::SUCCESS;
    }
}
