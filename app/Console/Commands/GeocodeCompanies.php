<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Company;
use App\Services\GeoDistanceService;
use App\Support\Typed;
use Illuminate\Console\Command;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Sleep;

class GeocodeCompanies extends Command
{
    protected $signature = 'companies:geocode {--limit=50}';

    protected $description = 'Fills in the coordinates of companies that have none, from the ZIP table, the cache or Google';

    public function handle(): void
    {
        $geo = resolve(GeoDistanceService::class);

        $companies = Company::query()->whereNotNull('zipcode')
            ->where(function (QueryBuilder $q): void {
                $q->whereNull('latitude')->orWhereNull('longitude');
            })
            ->limit(Typed::int($this->option('limit'), 50))
            ->get();

        if ($companies->isEmpty()) {
            $this->info('No company is missing coordinates.');

            return;
        }

        foreach ($companies as $company) {
            $coords = $geo->getCoordinatesCached($company->zipcode ?? '');
            if ($coords !== null) {
                $company->forceFill(['latitude' => $coords['lat'], 'longitude' => $coords['lng']])->save();
                $this->info("{$company->name}: {$company->zipcode} ({$coords['lat']}, {$coords['lng']})");
            } else {
                $this->warn("{$company->name}: no coordinates found.");
            }

            Sleep::sleep(1);
        }

        $this->info('Done.');
    }
}
