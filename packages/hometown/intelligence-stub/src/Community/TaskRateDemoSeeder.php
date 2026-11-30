<?php

declare(strict_types=1);

namespace Hometown\IntelligenceStub\Community;

use App\Contracts\Pricing\TaskRateSeedContract;
use Illuminate\Support\Facades\DB;
use Override;

/**
 * Ten demo rows for the open edition's calculator and engine, marked seed and not calibrated, each with its
 * US-MS row. A row someone changed is left alone.
 */
final class TaskRateDemoSeeder implements TaskRateSeedContract
{
    private const array ROWS = [
        ['home-improvement.fence.install', 'fence', 'install', 'linear_foot', 2.00, 0.1500, 4.0, 2],
        ['home-improvement.painting.interior', 'painting', 'interior', 'sq_ft', 1.00, 0.0200, 3.0, 1],
        ['home-improvement.drywall.repair', 'drywall', 'repair', 'each', 0.50, 1.5000, 1.5, 1],
        ['essential-trades.plumbing.faucet-install', 'plumbing', 'install', 'each', 0.50, 1.2500, 1.5, 1],
        ['essential-trades.electrical.outlet-install', 'electrical', 'install', 'each', 0.50, 1.0000, 1.5, 1],
        ['lawn-outdoor.lawn.mow', 'lawn', 'mow', 'sq_ft', 0.25, 0.0004, 1.0, 1],
        ['cleaning-services.house.standard-clean', 'cleaning', 'clean', 'room', 0.50, 0.7500, 2.0, 1],
        ['cleaning-services.gutter.clean', 'gutter', 'clean', 'linear_foot', 0.75, 0.0250, 2.0, 1],
        ['assembly-installation.furniture.assemble', 'furniture', 'assemble', 'each', 0.25, 1.5000, 1.0, 1],
        ['specialty-services.handyman.general', 'handyman', 'general', 'hour', 0.00, 1.0000, 1.0, 1],
    ];

    #[Override]
    public function seed(): void
    {
        foreach (self::ROWS as [$slug, $trade, $action, $unit, $setup, $perUnit, $min, $crew]) {
            DB::table('task_rates')->insertOrIgnore([
                'slug' => $slug, 'trade' => $trade, 'action' => $action, 'unit' => $unit, 'setup_hours' => $setup,
                'hours_per_unit' => $perUnit, 'min_hours' => $min, 'crew_size' => $crew, 'status' => 'seed',
                'notes' => 'Community demo row. Not calibrated.', 'hourly_band_min' => 45, 'hourly_band_max' => 95, 'typical_hourly' => 65,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $id = DB::table('task_rates')->where('slug', $slug)->value('id');
            DB::table('task_rate_regions')->insertOrIgnore([
                'task_rate_id' => $id, 'region_code' => 'US-MS', 'currency' => 'USD', 'hourly_band_min' => 45, 'hourly_band_max' => 95,
                'typical_hourly' => 65, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
