<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\SeoPage;
use App\Models\SeoRegionModifier;
use App\Models\SeoServiceTemplate;
use App\Models\UsLocation;
use App\Support\Typed;
use Illuminate\Console\Command;

class SeoProgressReport extends Command
{
    protected $signature = 'seo:progress';

    protected $description = 'Generate and display SEO progress report, updating docs/SEO_PROGRESS.md';

    public function handle(): int
    {
        $locations = UsLocation::count();
        $templates = SeoServiceTemplate::count();
        $modifiers = SeoRegionModifier::count();
        $totalPages = SeoPage::count();
        $publishedPages = SeoPage::published()->count();
        $statesCovered = UsLocation::distinct('state_abbr')->count('state_abbr');
        $totalViews = SeoPage::sum('views_count');

        // Avg content length
        $avgLength = Typed::float(data_get(SeoPage::published()->toBase()->selectRaw('AVG(LENGTH(content_body)) as avg_len')->first(), 'avg_len'));
        // rough word estimate
        $avgWords = round($avgLength / 5);

        $report = $this->reportOf($locations, $templates, $modifiers, $totalPages, $publishedPages, $totalViews, $statesCovered, $avgWords);

        // Write to file
        $path = base_path('docs/SEO_PROGRESS.md');
        file_put_contents($path, $report);

        // Display in console
        $this->info($report);

        return self::SUCCESS;
    }

    /**
     * The progress report as markdown.
     *
     * @param  int<0, max>  $locations
     * @param  int<0, max>  $templates
     * @param  int<0, max>  $modifiers
     * @param  int<0, max>  $totalPages
     * @param  int<0, max>  $publishedPages
     * @param  float|int|numeric-string  $totalViews
     * @param  int<0, max>  $statesCovered
     * @return non-falsy-string
     */
    private function reportOf(int $locations, int $templates, int $modifiers, int $totalPages, int $publishedPages, float|int|string $totalViews, int $statesCovered, float $avgWords): string
    {
        return <<<MD
# SEO Engine Progress

## Status: Active

## Data
- Locations imported: {$locations} / ~30,000
- Service templates: {$templates} / 38
- Region modifiers: {$modifiers} / 50

## Pages
- Total generated: {$totalPages}
- Published: {$publishedPages}
- Total page views: {$totalViews}

## Sitemaps
- States covered: {$statesCovered} / 50
- Total potential URLs: {$locations} x 38 = ~{$this->formatNumber($locations * 38)}

## Quality
- Avg content length: ~{$avgWords} words
- JSON-LD: Included on all pages
- Last updated: {$this->now()}

## Phases
- [x] Phase 1: Foundation (migrations, models, routes, robots.txt)
- [{$this->check($templates >= 38 && $modifiers >= 50)}] Phase 2: Content Engine (AI templates + region modifiers)
- [{$this->check($publishedPages > 0)}] Phase 3: Page Rendering (Blade templates, controller, JSON-LD)
- [x] Phase 4: Sitemaps + Indexing
- [{$this->check($publishedPages >= 1000)}] Phase 5: Warming + QA
- [{$this->check($publishedPages >= 10000)}] Phase 6: Polish

Last updated: {$this->now()}
MD;
    }

    private function check(bool $condition): string
    {
        return $condition ? 'x' : ' ';
    }

    private function now(): string
    {
        return now()->format('Y-m-d H:i').' UTC';
    }

    private function formatNumber(int $num): string
    {
        if ($num >= 1000000) {
            return round($num / 1000000, 1).'M';
        }

        if ($num >= 1000) {
            return round($num / 1000, 0).'K';
        }

        return (string) $num;
    }
}
