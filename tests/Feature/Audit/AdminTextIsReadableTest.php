<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use Tests\TestCase;

/**
 * Every colour the admin puts text in has to be readable. Three of them were not. --v2-fg-subtle sat at 2.98:1 against
 * white, the shade a disabled control uses, and it carries placeholders, search hints and the 12px group headings in
 * the command palette, and the sidebar's muted was 3.79:1. More in docs/internal/audit/AdminTextIsReadableTest.md.
 */
final class AdminTextIsReadableTest extends TestCase
{
    private const string TOKENS = 'resources/js/admin/tokens/design-tokens.css';

    /** Small text, WCAG AA. */
    private const float MINIMUM = 4.5;

    public function test_the_maths_agrees_with_a_known_pair(): void
    {
        // Black on white is 21:1 by definition; if this is wrong, nothing
        // below means anything.
        $this->assertEqualsWithDelta(21.0, $this->ratio([0, 0, 0], [0, 0, 100]), 0.1);
    }

    public function test_light_mode_text_clears_wcag_aa(): void
    {
        $light = $this->tokens()['light'];
        $white = [0.0, 0.0, 100.0];

        foreach (['v2-fg', 'v2-fg-muted', 'v2-fg-subtle'] as $token) {
            $this->assertArrayHasKey($token, $light);
            $this->assertIsArray($light[$token]);
            $this->assertGreaterThanOrEqual(
                self::MINIMUM,
                round($this->ratio($light[$token], $white), 2),
                "--{$token} is not readable on a light background",
            );
        }
    }

    public function test_the_sidebar_is_readable_too(): void
    {
        $light = $this->tokens()['light'];

        $this->assertGreaterThanOrEqual(
            self::MINIMUM,
            round($this->ratio($light['v2-sidebar-fg-muted'] ?? [0.0, 0.0, 0.0], $light['v2-sidebar-bg'] ?? [0.0, 0.0, 0.0]), 2),
            'the sidebar labels are not readable against the sidebar',
        );
    }

    /**
     * The scale has to stay a scale. Two tokens that both pass but read the
     * same are one token with two names, and the hierarchy they exist to
     * express is gone.
     */
    public function test_muted_and_subtle_are_still_two_different_things(): void
    {
        $light = $this->tokens()['light'];
        $white = [0.0, 0.0, 100.0];

        $muted = $this->ratio($light['v2-fg-muted'] ?? [0.0, 0.0, 0.0], $white);
        $subtle = $this->ratio($light['v2-fg-subtle'] ?? [0.0, 0.0, 0.0], $white);

        $this->assertGreaterThan(
            $subtle * 1.2,
            $muted,
            'muted and subtle are too close to tell apart',
        );
    }

    /** @return array{light: array<string, array{float, float, float}>} */
    private function tokens(): array
    {
        $css = file_get_contents(base_path(self::TOKENS));
        $this->assertNotFalse($css, 'the admin token file is missing');

        preg_match_all('/--(v2-[a-z0-9-]+):\s*([\d.]+)\s+([\d.]+)%\s+([\d.]+)%/i', $css, $m, PREG_SET_ORDER);

        // The panel is light only: every token is declared once.
        $light = [];
        foreach ($m as $match) {
            $light[$match[1]] = [(float) $match[2], (float) $match[3], (float) $match[4]];
        }

        return ['light' => $light];
    }

    /** @param array{0: float, 1: float, 2: float} $hsl */
    private function luminance(array $hsl): float
    {
        [$h, $s, $l] = [$hsl[0] / 360, $hsl[1] / 100, $hsl[2] / 100];

        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h * 6, 2) - 1));
        $m = $l - $c / 2;

        [$r, $g, $b] = match ((int) floor($h * 6) % 6) {
            0 => [$c, $x, 0], 1 => [$x, $c, 0], 2 => [0, $c, $x],
            3 => [0, $x, $c], 4 => [$x, 0, $c], default => [$c, 0, $x],
        };

        $channel = fn (float $v): float => ($v + $m) <= 0.03928
            ? ($v + $m) / 12.92
            : (((($v + $m) + 0.055) / 1.055) ** 2.4);

        return 0.2126 * $channel($r) + 0.7152 * $channel($g) + 0.0722 * $channel($b);
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $a
     * @param  array{0: float, 1: float, 2: float}  $b
     */
    private function ratio(array $a, array $b): float
    {
        $la = $this->luminance($a);
        $lb = $this->luminance($b);

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }
}
