<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SpecialtySubtype;
use App\Support\Typed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The sitemaps, written for the address they are asked on ($root, from SiteHost::root): the current one lists
 * the pages, an old one lists its own addresses so search engines find each redirect sooner.
 */
class SitemapService
{
    public function generateIndex(string $root): string
    {
        return Cache::remember('sitemap:index:'.$root, now()->addHours(24), function () use ($root): string {
            $states = DB::table('us_locations')
                ->select('state_abbr')
                ->distinct()
                ->orderBy('state_abbr')
                ->pluck('state_abbr');

            $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
            $xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

            $xml .= "  <sitemap>\n";
            $xml .= '    <loc>'.$root.'/sitemaps/sitemap-marketing.xml'."</loc>\n";
            $xml .= '    <lastmod>'.now()->toDateString()."</lastmod>\n";
            $xml .= "  </sitemap>\n";

            foreach ($states as $state) {
                $loc = $root.'/sitemaps/sitemap-'.strtolower(Typed::string($state)).'.xml';
                $xml .= "  <sitemap>\n";
                $xml .= "    <loc>{$loc}</loc>\n";
                $xml .= '    <lastmod>'.now()->toDateString()."</lastmod>\n";
                $xml .= "  </sitemap>\n";
            }

            $xml .= '</sitemapindex>';

            return $xml;
        });
    }

    public function generateMarketingSitemap(string $root): string
    {
        return Cache::remember('sitemap:marketing:'.$root, now()->addHours(24), function () use ($root): string {
            $routes = [
                ['path' => '/', 'priority' => '1.0', 'changefreq' => 'daily'],
                ['path' => '/about', 'priority' => '0.8', 'changefreq' => 'monthly'],
                ['path' => '/how-it-works', 'priority' => '0.9', 'changefreq' => 'monthly'],
                ['path' => '/pricing', 'priority' => '0.9', 'changefreq' => 'weekly'],
                ['path' => '/contact', 'priority' => '0.7', 'changefreq' => 'monthly'],
                ['path' => '/services', 'priority' => '0.9', 'changefreq' => 'weekly'],
                ['path' => '/guide', 'priority' => '0.6', 'changefreq' => 'monthly'],
                ['path' => '/store', 'priority' => '0.8', 'changefreq' => 'weekly'],
                ['path' => '/developers', 'priority' => '0.7', 'changefreq' => 'monthly'],
                ['path' => '/requests', 'priority' => '0.7', 'changefreq' => 'weekly'],
                ['path' => '/privacy-policy', 'priority' => '0.3', 'changefreq' => 'yearly'],
                ['path' => '/support', 'priority' => '0.5', 'changefreq' => 'monthly'],
            ];

            // Every request has its own page, so a search for the tool lands on it.
            foreach (\App\Http\Support\RequestedPlugins::all() as $row) {
                $routes[] = ['path' => '/requests/'.\App\Support\Typed::string($row['slug']), 'priority' => '0.5', 'changefreq' => 'weekly'];
            }

            $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
            $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

            foreach ($routes as $route) {
                $loc = rtrim($root.$route['path'], '/');
                $xml .= "  <url>\n";
                $xml .= "    <loc>{$loc}</loc>\n";
                $xml .= "    <changefreq>{$route['changefreq']}</changefreq>\n";
                $xml .= "    <priority>{$route['priority']}</priority>\n";
                $xml .= "  </url>\n";
            }

            $xml .= '</urlset>';

            return $xml;
        });
    }

    public function generateStateSitemap(string $stateAbbr, string $root): string
    {
        $stateAbbr = strtoupper($stateAbbr);
        $cacheKey = "sitemap:state:{$stateAbbr}:{$root}";

        return Cache::remember($cacheKey, now()->addHours(24), fn (): string => $this->stateSitemap($stateAbbr, $root));
    }

    /** Every service in every city of the state, then the state's own page per service, up to the 50,000 a sitemap holds. */
    private function stateSitemap(string $stateAbbr, string $root): string
    {
        // Subtypes as plain arrays, to save memory over 50,000 lines.
        $subtypes = SpecialtySubtype::with('specialty')->get()->map(fn (SpecialtySubtype $s): array => [
            'slug' => Str::slug($s->name),
            'specialty_slug' => $s->specialty->slug ?? Str::slug($s->specialty->name ?? 'services'),
        ])->all();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        $count = 0;
        $cities = DB::table('us_locations')->where('state_abbr', $stateAbbr)->orderBy('city')->select('city_slug', 'state_abbr')->lazy(500);
        foreach ($cities as $city) {
            $segment = Typed::string(data_get($city, 'city_slug')).'-'.strtolower(Typed::string(data_get($city, 'state_abbr')));
            foreach ($subtypes as $st) {
                if ($count >= 50000) {
                    break 2;
                }

                $xml .= self::url("{$root}/services/{$st['specialty_slug']}/{$st['slug']}/{$segment}", '0.7');
                $count++;
            }
        }

        foreach ($subtypes as $st) {
            $xml .= self::url("{$root}/services/{$st['specialty_slug']}/{$st['slug']}/".strtolower($stateAbbr), '0.8');
        }

        return $xml.'</urlset>';
    }

    private static function url(string $loc, string $priority): string
    {
        return "  <url>\n    <loc>{$loc}</loc>\n    <changefreq>weekly</changefreq>\n    <priority>{$priority}</priority>\n  </url>\n";
    }
}
