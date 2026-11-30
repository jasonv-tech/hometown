<?php

declare(strict_types=1);

namespace Tests\Feature\Seo;

use Tests\TestCase;

/** robots.txt is public: it carries rules and nothing else, and the chat links stay inside the group for every crawler. */
final class RobotsTxtCarriesOnlyItsRulesTest extends TestCase
{
    public function test_no_comment_reaches_the_file_and_the_chat_links_stay_in_the_first_group(): void
    {
        $body = (string) $this->get('/robots.txt')->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression('/^#/m', $body);
        $this->assertStringContainsString("Disallow: /session/\nDisallow: /*?*msg=\n", $body);
    }
}
