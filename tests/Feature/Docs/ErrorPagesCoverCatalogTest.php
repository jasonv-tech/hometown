<?php

declare(strict_types=1);

namespace Tests\Feature\Docs;

use App\Exceptions\PublicApi\Problem;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * Every error code the API returns has a documentation page with reviewed help in English and
 * Spanish, no page exists for a code the API does not return, and the 413 page states the same
 * limits nginx and the API enforce.
 */
final class ErrorPagesCoverCatalogTest extends TestCase
{
    public function test_every_code_has_a_page_and_every_page_a_code(): void
    {
        $this->assertEqualsCanonicalizing(array_keys(Problem::CATALOGUE), array_keys($this->texts()));
        foreach ($this->texts() as $code => $languages) {
            foreach (['en', 'es'] as $language) {
                foreach (['title', 'meaning', 'fix'] as $part) {
                    $this->assertNotSame('', trim($languages[$language][$part] ?? ''), "{$code}.{$language}.{$part}");
                }
            }

            $this->assertSame(Problem::CATALOGUE[$code][1] ?? null, $languages['en']['title'], "{$code}: the page and the API carry the same title");
        }
    }

    public function test_the_413_page_states_the_limits_nginx_and_the_api_enforce(): void
    {
        $nginx = (string) file_get_contents(base_path('deploy/nginx/sites/api.wfskills.com.conf'));
        preg_match_all('/client_max_body_size (\d+)M;/', $nginx, $sizes);
        $page = $this->texts()['payload_too_large']['en']['meaning'] ?? '';

        $this->assertSame(['1', '30'], $sizes[1]);
        $this->assertStringContainsString('30 MB for POST /v1/estimates', $page);
        $this->assertStringContainsString('1 MB for any other operation', $page);
        $this->assertStringContainsString((int) config('platform.images.max_bytes') / 1024 / 1024 .' MB', $page);
    }

    public function test_the_sandbox_page_states_the_daily_cap_the_api_enforces(): void
    {
        $this->assertStringContainsString('up to '.config('platform.limits.sandbox_daily_cap').' estimates a day together, sandbox inputs included', $this->texts()['sandbox_daily_cap_reached']['en']['meaning'] ?? '');
    }

    public function test_the_export_writes_one_entry_per_code_with_its_slug(): void
    {
        $path = 'storage/framework/testing/errors-'.getmypid().'.json';
        $this->assertSame(0, Artisan::call('platform:export-errors', ['--path' => $path]));
        $errors = json_decode((string) file_get_contents(base_path($path)), true);
        unlink(base_path($path));

        $this->assertIsArray($errors);
        $this->assertCount(count(Problem::CATALOGUE), $errors);
        $paused = collect($errors)->firstWhere('code', 'api_key_paused');
        $this->assertIsArray($paused);
        $this->assertSame(['code' => 'api_key_paused', 'slug' => 'api-key-paused', 'status' => 403, 'title' => 'API key paused'], array_intersect_key($paused, array_flip(['code', 'slug', 'status', 'title'])));
    }

    /** @return array<string, array<string, array{title: string, meaning: string, fix: string}>> */
    private function texts(): array
    {
        $texts = json_decode((string) file_get_contents(base_path('docs-site/errors/texts.json')), true);
        $this->assertIsArray($texts);

        /** @var array<string, array<string, array{title: string, meaning: string, fix: string}>> $texts */
        return $texts;
    }
}
