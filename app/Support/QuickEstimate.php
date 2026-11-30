<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The fallback price for a quick booking when the pricing engine has none: a baseline range per trade, nudged by words
 * in the description (urgent, large, commercial, small). A contractor mid-booking needs a number in the box.
 */
final class QuickEstimate
{
    /** min, max and suggested, in dollars, by trade. */
    private const array BASES = [
        'plumbing' => [120, 450, 240],
        'electrical' => [150, 600, 300],
        'hvac' => [200, 900, 450],
        'roofing' => [400, 4000, 1500],
        'painting' => [250, 2500, 800],
        'landscaping' => [120, 1200, 350],
        'carpentry' => [180, 1500, 500],
        'flooring' => [300, 3500, 1200],
        'general handyman' => [80, 500, 180],
        'handyman' => [80, 500, 180],
        'pressure washing' => [120, 600, 280],
        'gutter cleaning' => [100, 350, 180],
        'deck building' => [800, 8000, 3500],
        'cleaning' => [80, 400, 160],
        'appliance repair' => [120, 500, 240],
        'window' => [150, 800, 320],
        'blind' => [80, 400, 180],
        'blinds' => [80, 400, 180],
        'tile' => [200, 2000, 700],
    ];

    /** How each kind of word moves the price. */
    private const array NUDGES = [
        '/\b(urgent|emergency|asap|tonight|today)\b/i' => 1.3,
        '/\b(large|big|whole house|full|complete)\b/i' => 1.4,
        '/\b(commercial|office|business|store)\b/i' => 1.5,
        '/\b(small|tiny|quick|minor)\b/i' => 0.7,
    ];

    /** @return array{min: int, max: int, suggested: int, rationale: string} */
    public static function for(string $serviceType, string $description): array
    {
        [$min, $max, $suggested] = self::base(strtolower(trim($serviceType)));
        $multiplier = 1.0;
        foreach (self::NUDGES as $pattern => $factor) {
            $multiplier *= preg_match($pattern, strtolower($description)) === 1 ? $factor : 1.0;
        }

        $min = (int) round($min * max(0.6, $multiplier - 0.3));
        $max = (int) round($max * min(2.0, $multiplier + 0.2));
        $why = match (true) {
            $multiplier >= 1.3 => 'urgency/scope keywords pushed it higher.',
            $multiplier <= 0.8 => 'scope keywords pulled it lower.',
            default => 'no adjustments from your description.',
        };

        return [
            'min' => $min,
            'max' => $max,
            'suggested' => (int) round($suggested * $multiplier),
            'rationale' => sprintf('Baseline for %s ranges %s–%s; %s', $serviceType, '$'.number_format($min), '$'.number_format($max), $why),
        ];
    }

    /** @return array{0: int, 1: int, 2: int} */
    private static function base(string $service): array
    {
        if (isset(self::BASES[$service])) {
            return self::BASES[$service];
        }

        foreach (self::BASES as $trade => $range) {
            if (str_contains($service, $trade)) {
                return $range;
            }
        }

        return [100, 600, 250];
    }
}
