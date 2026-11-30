<?php

declare(strict_types=1);

namespace App\Services\Moderation;

use App\Models\Moderation\ModerationEvent;
use App\Support\Typed;
use Illuminate\Support\Facades\Config;

/**
 * What the scores decide: a score at its category's threshold rejects, one inside the grey band below it waits for a
 * person, the rest pass. More in docs/internal/audit/ModerationVerdict.md.
 */
final readonly class ModerationVerdict
{
    /** Below this a score is noise (0.0027 sexual/minors on "hello"), whatever the band says. */
    public const float GREY_FLOOR = 0.02;

    /** A rejection this close to its threshold, on text with trade jargon in it, is a person's call instead. */
    private const float JARGON_MARGIN = 0.05;

    /** @param  list<string>  $flags */
    private function __construct(public string $action, public string $severity, public array $flags, public ?string $reason) {}

    /** @param  array<array-key, mixed>  $scores  by category */
    public static function forText(array $scores, string $normalized): self
    {
        $thresholds = Config::array('moderation.thresholds', []);
        $verdict = self::from($scores, array_map(static fn (int|string $category): float => Typed::float($thresholds[$category] ?? null, 1.01), array_combine(array_keys($scores), array_keys($scores))), self::severityOfText(...));
        $overage = 0.0;
        foreach ($scores as $category => $score) {
            $overage = max($overage, Typed::float($score) - Typed::float($thresholds[$category] ?? null, 1.01));
        }

        // Trade jargon shielding: rejected only just over the line, on text the trade talks in, a person decides.
        if ($verdict->action === ModerationEvent::ACTION_REJECTED && $overage < self::JARGON_MARGIN && self::hasTradeJargon($normalized)) {
            return new self(ModerationEvent::ACTION_FLAGGED, $verdict->severity, [...$verdict->flags, 'jargon_shield_applied'], $verdict->reason);
        }

        return $verdict;
    }

    /** @param  array<array-key, mixed>  $scores  by category of the rubric */
    public static function forImage(array $scores): self
    {
        $rubric = array_map(Typed::float(...), Config::array('moderation.image_rubric', []));

        return self::from(
            array_map(static fn (int|string $category): float => Typed::float($scores[$category] ?? null), array_combine(array_keys($rubric), array_keys($rubric))),
            $rubric,
            static fn (string $category): string => $category === 'csam' ? ModerationEvent::SEVERITY_CRITICAL : ModerationEvent::SEVERITY_HIGH,
        );
    }

    public static function rank(string $severity): int
    {
        return match ($severity) {
            ModerationEvent::SEVERITY_CRITICAL => 4,
            ModerationEvent::SEVERITY_HIGH => 3,
            ModerationEvent::SEVERITY_MEDIUM => 2,
            default => 1,
        };
    }

    /**
     * @param  array<array-key, mixed>  $scores
     * @param  array<array-key, float>  $thresholds
     * @param  callable(string): string  $severityOf
     */
    private static function from(array $scores, array $thresholds, callable $severityOf): self
    {
        $grey = Config::float('moderation.grey_band', 0.10);
        $action = ModerationEvent::ACTION_APPROVED;
        $severity = ModerationEvent::SEVERITY_LOW;
        $flags = [];
        $reason = null;
        foreach ($thresholds as $category => $threshold) {
            $category = (string) $category;
            $score = Typed::float($scores[$category] ?? null);
            if ($score >= $threshold) {
                $flags[] = $category;
                $reason ??= $category;
                $action = ModerationEvent::ACTION_REJECTED;
                $severity = self::rank($severityOf($category)) > self::rank($severity) ? $severityOf($category) : $severity;
            } elseif ($action === ModerationEvent::ACTION_APPROVED && $score >= $threshold - $grey && $score >= self::GREY_FLOOR) {
                $action = ModerationEvent::ACTION_FLAGGED;
                $reason ??= "borderline:{$category}";
                $flags[] = "borderline:{$category}";
                $severity = ModerationEvent::SEVERITY_MEDIUM;
            }
        }

        return new self($action, $severity, $flags, $reason);
    }

    private static function severityOfText(string $category): string
    {
        return match (true) {
            str_contains($category, 'minors') || str_contains($category, 'csam') => ModerationEvent::SEVERITY_CRITICAL,
            str_contains($category, 'threatening') || str_contains($category, 'violence/graphic') => ModerationEvent::SEVERITY_HIGH,
            default => ModerationEvent::SEVERITY_MEDIUM,
        };
    }

    private static function hasTradeJargon(string $text): bool
    {
        $lower = strtolower($text);

        return array_any(Config::array('moderation.jargon_allowlist', []), static fn (mixed $token): bool => str_contains($lower, strtolower(Typed::string($token))));
    }
}
