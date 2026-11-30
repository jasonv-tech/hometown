<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The "try it" panel of developers.wfskills.com calls the Estimate API from the browser; any other site cannot. */
final class TheDocsSiteMayCallTheApiTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;

    public function test_the_docs_site_passes_the_preflight_and_reads_the_headers(): void
    {
        $url = 'https://'.config('platform.host').'/v1/estimates';
        $this->call('OPTIONS', $url, server: [
            'HTTP_ORIGIN' => 'https://developers.wfskills.com',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization, idempotency-key, content-type, hometown-version',
        ])->assertNoContent()->assertHeader('Access-Control-Allow-Origin', 'https://developers.wfskills.com');

        [, $secret] = $this->key($this->tenant());
        $exposed = (string) $this->api('GET', 'me', $secret, headers: ['Origin' => 'https://developers.wfskills.com'])
            ->assertOk()->assertHeader('Access-Control-Allow-Origin', 'https://developers.wfskills.com')
            ->headers->get('Access-Control-Expose-Headers');
        foreach (['X-Request-Id', 'RateLimit', 'X-Credits-Used'] as $header) {
            $this->assertStringContainsString($header, $exposed);
        }
    }

    public function test_another_site_gets_no_cors_answer(): void
    {
        [, $secret] = $this->key($this->tenant());

        $this->api('GET', 'me', $secret, headers: ['Origin' => 'https://example.com'])->assertOk()->assertHeaderMissing('Access-Control-Allow-Origin');
    }
}
