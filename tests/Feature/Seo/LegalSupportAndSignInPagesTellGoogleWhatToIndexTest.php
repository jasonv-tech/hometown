<?php

declare(strict_types=1);

namespace Tests\Feature\Seo;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Search Console, 26 Nov 2026: "Duplicate without user-selected canonical" on myhomet.com, and pages "indexed, though
 * blocked by robots.txt". The legal, support and guide pages name their own address on the site's host, and the sign-in
 * pages ask to stay out of the index, which Google reads only because robots.txt lets it in.
 */
final class LegalSupportAndSignInPagesTellGoogleWhatToIndexTest extends TestCase
{
    use RefreshDatabase;

    /** @return iterable<string, array{string}> */
    public static function pages(): iterable
    {
        foreach (['/privacy-policy', '/terms-of-service', '/community-guidelines', '/support', '/guide', '/login', '/register'] as $path) {
            yield $path => [$path];
        }
    }

    #[DataProvider('pages')]
    public function test_the_page_names_its_canonical_on_the_site_host(string $path): void
    {
        config(['app.url' => 'https://myhomet.com']);

        $this->get('https://attacker.example'.$path)->assertOk()
            ->assertSeeHtml('<link rel="canonical" href="https://myhomet.com'.$path.'">')
            ->assertDontSeeHtml('rel="canonical" href="https://attacker.example');
    }

    public function test_the_sign_in_pages_stay_out_of_the_index_and_robots_lets_google_read_that(): void
    {
        $this->get('/login')->assertSeeHtml('<meta name="robots" content="noindex, follow">');
        $this->get('/register')->assertSeeHtml('<meta name="robots" content="noindex, follow">');

        $robots = (string) $this->get('/robots.txt')->getContent();
        $this->assertStringNotContainsString('Disallow: /login', $robots);
        $this->assertStringNotContainsString('Disallow: /register', $robots);
        $this->assertStringContainsString('Disallow: /*?*msg=', $robots);
    }
}
