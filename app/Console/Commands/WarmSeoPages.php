<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\SeoServiceTemplate;
use App\Models\SpecialtySubtype;
use App\Models\UsLocation;
use App\Services\SeoContentService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

class WarmSeoPages extends Command
{
    protected $signature = 'seo:warm-pages
        {--limit=500 : Number of top cities to pre-generate}
        {--state= : Only warm pages for a specific state}';

    protected $description = 'Pre-generate SEO pages for top cities by population';

    public function handle(SeoContentService $seoContent): int
    {
        $limit = (int) $this->option('limit');

        $citiesQuery = UsLocation::query();

        if ((($state = $this->option('state')) ?? '') !== '') {
            $citiesQuery->where('state_abbr', strtoupper(($state ?? '')));
        }

        $cities = $citiesQuery->topCities($limit)->get();

        if ($cities->isEmpty()) {
            $this->warn('No cities found.');

            return self::SUCCESS;
        }

        // Check templates exist
        $templateCount = SeoServiceTemplate::count();
        if ($templateCount === 0) {
            $this->error('No service templates found. Run seo:generate-templates first.');

            return self::FAILURE;
        }

        $subtypes = SpecialtySubtype::with('specialty')->get();

        $totalPages = $cities->count() * $subtypes->count();
        $this->info("Warming {$totalPages} pages ({$cities->count()} cities x {$subtypes->count()} services)...");

        $bar = $this->output->createProgressBar($totalPages);
        $bar->start();

        $generated = 0;
        $errors = 0;

        foreach ($cities as $city) {
            foreach ($subtypes as $subtype) {
                $specialtySlug = $subtype->specialty->slug ?? Str::slug($subtype->specialty->name ?? 'services');

                try {
                    $seoContent->getOrCreatePage($subtype, $city, $specialtySlug);
                    $generated++;
                } catch (Throwable) {
                    $errors++;
                }

                $bar->advance();
            }
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("Done: {$generated} pages generated, {$errors} errors.");

        return self::SUCCESS;
    }
}
