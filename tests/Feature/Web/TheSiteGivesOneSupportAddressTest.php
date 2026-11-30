<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use Tests\TestCase;

/**
 * The support page gave support@hometownworkforce.com, the terms and the community guidelines support@wfskills.com, and
 * the sign-up and password pages hello@wfskills.com, while the team's emails asked for replies at yet another. One
 * address now, the one the team's email replies go to.
 */
final class TheSiteGivesOneSupportAddressTest extends TestCase
{
    public function test_every_page_that_gives_an_address_gives_the_same_one(): void
    {
        $address = (string) config('mail.support_address');

        foreach (['/support', '/terms-of-service', '/community-guidelines', route('password.request')] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertStringContainsString("mailto:{$address}", (string) $html, $page);
            $this->assertDoesNotMatchRegularExpression('/mailto:(support|hello)@(?!'.preg_quote(substr($address, (int) strpos($address, '@') + 1), '/').')/', (string) $html, $page);
        }
    }
}
