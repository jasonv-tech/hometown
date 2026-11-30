<?php

declare(strict_types=1);

namespace Tests\Feature\Seo;

use App\Support\SiteHost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** A canonical link names the current host, whatever Host header the request came in with. */
final class TheCanonicalLinkNamesTheCurrentHostTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_spoofed_host_never_reaches_a_canonical_link(): void
    {
        config(['app.url' => 'https://myhomet.com']);
        $this->get('https://attacker.example/');

        $this->assertSame('https://attacker.example/services/exterior', url('/services/exterior'), 'url() follows the Host header');
        $this->assertSame('https://myhomet.com/services/exterior', SiteHost::url('/services/exterior'));
        $this->assertSame('https://myhomet.com/', SiteHost::url('//elsewhere.example'));
    }

    public function test_the_services_index_links_its_canonical_on_the_current_host(): void
    {
        config(['app.url' => 'https://myhomet.com']);

        $this->get('https://attacker.example/services')->assertOk()->assertSeeHtml('<link rel="canonical" href="https://myhomet.com/services">')->assertDontSeeHtml('attacker.example/services');
    }
}
