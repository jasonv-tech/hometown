<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Support\PlainText;
use PHPUnit\Framework\TestCase;

final class MarkdownPlaintextTest extends TestCase
{
    public function test_strips_bold_italic_and_code(): void
    {
        $this->assertSame('Hello world now', PlainText::fromMarkdown('**Hello** _world_ `now`'));
    }

    public function test_keeps_link_and_image_labels(): void
    {
        $this->assertSame('See the docs', PlainText::fromMarkdown('See [the docs](https://x.com)'));
        $this->assertSame('a photo', PlainText::fromMarkdown('![a photo](https://x.com/p.png)'));
    }

    public function test_strips_headings_quotes_and_lists(): void
    {
        $md = "# Title\n> quoted\n- one\n- two\n1. first";
        $this->assertSame("Title\nquoted\none\ntwo\nfirst", PlainText::fromMarkdown($md));
    }

    public function test_collapses_blank_lines_and_trims(): void
    {
        $this->assertSame("a\n\nb", PlainText::fromMarkdown("\n\na\n\n\n\nb\n\n"));
    }

    public function test_plain_text_is_unchanged(): void
    {
        $this->assertSame('Just a normal line.', PlainText::fromMarkdown('Just a normal line.'));
    }
}
