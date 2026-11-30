<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\UsLocation;
use Carbon\CarbonInterface;
use Generator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Console\Helper\ProgressBar;

/** The US cities and their nearest ZIP, from the CSV datasets in database/data, into us_locations. */
class ImportUsLocations extends Command
{
    protected $signature = 'seo:import-locations {--fresh : Truncate table before importing}';

    protected $description = 'Import US cities and ZIP codes from CSV datasets into us_locations table';

    /** @var array<string, list<array{zip: string, lat: float, lng: float}>> ZIP points by a 0.1-degree grid cell */
    private array $zipIndex = [];

    public function handle(): int
    {
        if ($this->option('fresh') === true) {
            DB::table('us_locations')->truncate();
            $this->info('Table truncated.');
        }

        if (UsLocation::query()->count() > 0) {
            $this->warn('Table already has data. Use --fresh to reimport.');

            return self::SUCCESS;
        }

        $this->loadZipIndex();
        $this->importCities();
        $this->info('Import complete: '.UsLocation::query()->count().' locations.');

        return self::SUCCESS;
    }

    private function loadZipIndex(): void
    {
        $zipFile = database_path('data/zipcodes_raw.csv');
        if (! file_exists($zipFile)) {
            $this->warn('ZIP code file not found. Cities will be imported without ZIP codes.');

            return;
        }

        $this->info('Loading ZIP code index...');
        foreach ($this->rows($zipFile) as $row) {
            if (count($row) < 3) {
                continue;
            }

            [$zip, $lat, $lng] = [trim($row[0]), (float) trim($row[1]), (float) trim($row[2])];
            if ($lat !== 0.0 || $lng !== 0.0) {
                $this->zipIndex[round($lat, 1).','.round($lng, 1)][] = ['zip' => $zip, 'lat' => $lat, 'lng' => $lng];
            }
        }

        $this->info('ZIP index loaded: '.count($this->zipIndex).' grid cells.');
    }

    /** One row per city and state (ID,STATE_CODE,STATE_NAME,CITY,COUNTY,LATITUDE,LONGITUDE), the first one met. */
    private function importCities(): void
    {
        $citiesFile = database_path('data/us_cities_raw.csv');
        if (! file_exists($citiesFile)) {
            $this->error('Cities CSV not found at: '.$citiesFile);

            return;
        }

        $count = 0;
        $bar = $this->output->createProgressBar(29880);
        $bar->start();
        foreach (array_chunk($this->distinctCities($citiesFile, $bar), 500) as $batch) {
            DB::table('us_locations')->insert($batch);
            $count += count($batch);
        }

        $bar->finish();
        $this->newLine();
        $this->info("Inserted {$count} cities.");
    }

    /**
     * Each city once, by its slug and state, read row by row.
     *
     * @return list<array<string, mixed>>
     */
    private function distinctCities(string $citiesFile, ProgressBar $bar): array
    {
        $cities = [];
        foreach ($this->rows($citiesFile) as $row) {
            $city = count($row) >= 7 ? $this->city($row) : null;
            if ($city !== null) {
                $cities[$city['city_slug'].'-'.$city['state_abbr']] ??= $city;
            }

            $bar->advance();
        }

        return array_values($cities);
    }

    /**
     * @param  list<string>  $row
     * @return array{city: string, state_name: string, state_abbr: string, zipcode: ?string, latitude: float, longitude: float, population: null, county: string, city_slug: string, created_at: CarbonInterface, updated_at: CarbonInterface}
     */
    private function city(array $row): array
    {
        [$stateAbbr, $stateName, $city, $county, $lat, $lng] = [$row[1] ?? '', $row[2] ?? '', $row[3] ?? '', $row[4] ?? '', $row[5] ?? '', $row[6] ?? ''];

        return [
            'city' => trim($city),
            'state_name' => trim($stateName),
            'state_abbr' => strtoupper(trim($stateAbbr)),
            'zipcode' => $this->findNearestZip((float) $lat, (float) $lng),
            'latitude' => (float) $lat,
            'longitude' => (float) $lng,
            'population' => null,
            'county' => trim($county),
            'city_slug' => Str::slug($city),
            'created_at' => Date::now(),
            'updated_at' => Date::now(),
        ];
    }

    /** The ZIP whose point is closest, among the grid cell and the eight around it. */
    private function findNearestZip(float $lat, float $lng): ?string
    {
        $candidates = [];
        foreach ([-0.1, 0.0, 0.1] as $dLat) {
            foreach ([-0.1, 0.0, 0.1] as $dLng) {
                array_push($candidates, ...($this->zipIndex[round($lat + $dLat, 1).','.round($lng + $dLng, 1)] ?? []));
            }
        }

        $nearest = null;
        $minDist = PHP_FLOAT_MAX;
        foreach ($candidates as $c) {
            $dist = (($c['lat'] - $lat) ** 2) + (($c['lng'] - $lng) ** 2);
            if ($dist < $minDist) {
                $minDist = $dist;
                $nearest = $c['zip'];
            }
        }

        return $nearest;
    }

    /**
     * The rows of a CSV after its header, each cell a string.
     *
     * @return Generator<int, list<string>>
     */
    private function rows(string $path): Generator
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return;
        }

        fgetcsv($handle, escape: '\\');
        while (($row = fgetcsv($handle, escape: '\\')) !== false) {
            yield array_map(static fn (?string $cell): string => $cell ?? '', $row);
        }

        fclose($handle);
    }
}
