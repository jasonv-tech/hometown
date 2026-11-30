<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Services\Moderation\ModerationVerdict;
use App\Support\Typed;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

/**
 * Every photo a contractor posted was flagged as borderline child sexual abuse material. Not some, every one. More in
 * docs/internal/audit/AMirrorIsNotBorderlineCsamTest.md.
 */
final class AMirrorIsNotBorderlineCsamTest extends TestCase
{
    public function test_an_ordinary_work_photo_is_not_flagged(): void
    {
        // What a photo of a hung mirror actually scores.
        [$action, , $flags, $reason] = $this->classify([
            'nsfw' => 0.001, 'csam' => 0.0, 'violence' => 0.002,
            'gore' => 0.0, 'weapons' => 0.001, 'drugs' => 0.0,
            'hate_symbols' => 0.0, 'pii_exposed' => 0.01,
        ]);

        $this->assertSame('approved', $action, 'a mirror hanging job was flagged as borderline csam');
        $this->assertSame([], $flags);
        $this->assertNull($reason);
    }

    /**
     * The specific arithmetic, stated on its own so the reason survives even if
     * the rubric is retuned later.
     */
    public function test_a_clean_image_is_approved_and_no_bands_floor_is_negative(): void
    {
        $grey = Config::float('moderation.grey_band', 0.10);
        $rubric = array_map(Typed::float(...), Config::array('moderation.image_rubric', []));

        // The arithmetic, stated on its own so the reason survives a retune. csam's raw band floor really is negative
        // (0.05 - 0.10 = -0.05) and retuning the rubric will not change that; what makes it harmless is that GREY_FLOOR
        // clamps the lower bound. So the invariant to hold is about the EFFECTIVE bound, not the raw subtraction.
        $floor = ModerationVerdict::GREY_FLOOR;

        foreach ($rubric as $category => $threshold) {
            $this->assertGreaterThan(
                0.0,
                max($threshold - $grey, $floor),
                sprintf('the effective grey band for %s starts at or below zero, so every image falls in it', $category),
            );
        }

        // And the behaviour: an image that scores zero on everything.
        [$action, , $flags] = $this->classify(array_fill_keys(array_keys($rubric), 0.0));

        $this->assertSame('approved', $action, 'a clean image was flagged as '.implode(', ', $flags));
    }

    public function test_a_real_detection_still_rejects(): void
    {
        [$action, $severity, $flags] = $this->classify(['csam' => 0.9]);

        $this->assertSame('rejected', $action);
        $this->assertSame('critical', $severity);
        $this->assertContains('csam', $flags);
    }

    /** And the grey band still does its job where the band is real. */
    public function test_a_genuinely_borderline_score_is_still_flagged(): void
    {
        // nsfw threshold 0.85, band down to 0.75.
        [$action, , $flags] = $this->classify(['nsfw' => 0.80]);

        $this->assertSame('flagged_for_review', $action);
        $this->assertContains('borderline:nsfw', $flags);
    }

    /**
     * @param  array<array-key, float>  $scores
     * @return array{0: string, 1: string, 2: list<string>, 3: ?string}
     */
    private function classify(array $scores): array
    {
        $verdict = ModerationVerdict::forImage($scores);

        return [$verdict->action, $verdict->severity, $verdict->flags, $verdict->reason];
    }
}
