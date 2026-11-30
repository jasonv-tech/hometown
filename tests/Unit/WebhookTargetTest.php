<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Platform\WebhookTarget;
use PHPUnit\Framework\TestCase;

/** Every request to a webhook URL follows no redirect and connects to the address that was checked. */
final class WebhookTargetTest extends TestCase
{
    public function test_the_request_is_pinned_to_the_checked_address_and_follows_no_redirect(): void
    {
        $target = new WebhookTarget('https://hooks.example.com:8443/in', 'hooks.example.com', 8443, '93.184.216.34');

        $this->assertSame(['allow_redirects' => false, 'curl' => [CURLOPT_RESOLVE => ['hooks.example.com:8443:93.184.216.34']]], $target->httpOptions());
        $this->assertSame('[2606:2800::1]:443:[2606:2800::1]', new WebhookTarget('https://[2606:2800::1]/in', '2606:2800::1', 443, '2606:2800::1')->curlResolve());
    }
}
