<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use Tests\TestCase;

/**
 * The policy is report-only until SECURITY_CSP_ENFORCED, which goes on after seven days with no
 * violation in storage/logs/csp.log. connect-src stays the site itself: the playground calls the API
 * through the site's own proxy.
 */
final class CspEnforcedHeaderTest extends TestCase
{
    public function test_enforced_the_policy_is_the_real_header_and_upgrades_requests(): void
    {
        config(['security.csp_enforced' => true]);

        $response = $this->get('/login')->assertHeaderMissing('Content-Security-Policy-Report-Only');
        $policy = (string) $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString('upgrade-insecure-requests', $policy);
        $this->assertStringContainsString("connect-src 'self'", $policy);
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9+\\/=]+'/", $policy);
        $this->assertStringContainsString('report-uri /csp-report', $policy);
    }

    public function test_until_then_it_only_reports(): void
    {
        config(['security.csp_enforced' => false]);

        $response = $this->get('/login')->assertHeaderMissing('Content-Security-Policy');

        $this->assertStringNotContainsString('upgrade-insecure-requests', (string) $response->headers->get('Content-Security-Policy-Report-Only'));
    }
}
