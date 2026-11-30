<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;
use Tests\Architecture\Concerns\KnownExceptions;
use Tests\TestCase;

/** Every page has a render and every render has its page: in the panel (Inertia) and on the site (data-page). */
final class InertiaPagesAreRenderedTest extends TestCase
{
    use KnownExceptions;

    public function test_every_panel_render_has_its_page_and_every_page_is_rendered(): void
    {
        $rendered = [];
        foreach (File::allFiles(base_path('app')) as $file) {
            preg_match_all("/Inertia::render\(\s*'([^']+)'/", $file->getContents(), $m);
            $rendered = [...$rendered, ...$m[1]];
        }

        foreach (File::allFiles(base_path('routes')) as $file) {
            preg_match_all("/Inertia::render\(\s*'([^']+)'/", $file->getContents(), $m);
            $rendered = [...$rendered, ...$m[1]];
        }

        $pagesDir = base_path('resources/js/admin/pages').'/';
        $pages = array_map(static fn (SplFileInfo $file): string => substr($file->getPathname(), strlen($pagesDir), -4), File::allFiles($pagesDir));

        $this->assertOnlyKnown('inertia-pages', [
            ...array_values(array_map(static fn (string $name): string => "rendered without a page: {$name}", array_diff($rendered, $pages))),
            ...array_values(array_map(static fn (string $name): string => "page never rendered: {$name}", array_diff($pages, $rendered))),
        ]);
    }

    public function test_every_site_page_has_its_component_and_every_component_its_page(): void
    {
        $named = ['splash'];
        foreach (File::allFiles(base_path('resources/views')) as $view) {
            preg_match_all('/data-page="([a-z0-9-]+)"/', $view->getContents(), $m);
            $named = [...$named, ...$m[1]];
        }

        preg_match_all("/page:[^\n]*/", File::get(app_path('Support/Seo/SeoFor.php')), $lines);
        preg_match_all("/'([a-z0-9-]+)'/", implode("\n", $lines[0]), $seo);
        $named = array_unique([...$named, ...$seo[1]]);
        // The developer portal renders its pages through page.blade.php, named by each controller.
        foreach (File::allFiles(app_path('Http/Controllers/Web/Developer')) as $controller) {
            preg_match_all("/->page\\('([a-z0-9-]+)'/", $controller->getContents(), $m);
            $named = [...$named, ...$m[1]];
        }

        preg_match_all("/case '([^']+)':/", File::get(resource_path('js/web-app.tsx')), $cases);
        preg_match_all("/'(developer-[a-z-]+)'/", File::get(resource_path('js/portal/developer-pages.tsx')), $portal);
        $components = array_unique([...$cases[1], ...$portal[1]]);

        $this->assertOnlyKnown('site-pages', [
            ...array_map(fn (string $name): string => "data-page without a component: {$name}", array_diff($named, $components)),
            ...array_map(fn (string $name): string => "component without a data-page: {$name}", array_diff($components, $named)),
        ]);
    }
}
