<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Whether a job belongs to the trades a contractor actually sells. The assistant's SMS prompt is told what the business
 * does and told not to price anything else. More in docs/internal/audit/ServiceScope.md.
 */
final class ServiceScope
{
    /** Subtype name (as seeded) => the words that unambiguously mean it. */
    private const array TRADE_WORDS = [
        'Roofing' => ['roof', 'roofing', 'shingle', 'reroof', 're-roof', 'techo', 'tejado'],
        'Plumbing' => ['plumb', 'plomer', 'water heater', 'calentador', 'faucet', 'toilet', 'inodoro', 'sewer', 'drain clog', 'clogged drain', 'burst pipe'],
        'Electrical' => ['electric', 'eléctric', 'electric panel', 'breaker', 'outlet', 'rewire', 'wiring', 'amp panel'],
        'HVAC' => ['hvac', 'air condition', 'aire acondicionado', 'furnace', 'heat pump', 'ductwork', 'ac unit'],
        'Pest Control' => ['pest', 'termite', 'termita', 'exterminat', 'roach', 'bed bug'],
        'Pool Service' => ['pool service', 'pool cleaning', 'piscina', 'alberca'],
        'Hot Tub Service' => ['hot tub', 'jacuzzi', 'swim spa'],
        'Chimney Sweep' => ['chimney', 'chimenea'],
        'Septic Tank Service' => ['septic', 'séptic'],
        'Tree Services' => ['tree removal', 'tree trimming', 'stump', 'árbol', 'poda de árbol'],
        'Appliance Repair' => ['appliance', 'electrodoméstic', 'dishwasher', 'refrigerator', 'washing machine', 'clothes dryer', 'oven repair'],
        'Garage Door Repair' => ['garage door', 'puerta de garaje'],
        'Locksmith' => ['locksmith', 'rekey', 'cerrajer'],
        'Moving Services' => ['moving service', 'movers', 'mudanza'],
        'Junk Removal' => ['junk removal', 'haul away', 'dumpster'],
        'Auto Detailing' => ['auto detail', 'car detail'],
        'Pet Grooming' => ['pet groom', 'dog groom'],
        'Dog Walking/Pet Sitting' => ['dog walking', 'pet sitting'],
        'Snow Removal' => ['snow removal', 'plow the'],
        'Irrigation/Sprinkler Service' => ['sprinkler', 'irrigation', 'riego'],
        'Flooring Installation' => ['flooring install', 'hardwood floor', 'laminate floor', 'vinyl plank'],
        'Tile Installation' => ['tile install', 'backsplash', 'azulejo'],
        'Drywall Repair' => ['drywall', 'sheetrock', 'tablaroca'],
        'Smart Home Installation' => ['smart home', 'smart thermostat', 'video doorbell'],
        'TV Mounting' => ['tv mount', 'mount a tv', 'montar la tele'],
        'Furniture Assembly' => ['furniture assembly', 'assemble furniture', 'armar mueble'],
        'Window Cleaning' => ['window cleaning', 'limpiar ventanas'],
        'Pressure Washing' => ['pressure wash', 'power wash'],
        'Gutter Cleaning' => ['gutter clean', 'limpiar canaletas', 'limpieza de canaletas'],
        'House Cleaning' => ['house cleaning', 'deep clean the house', 'limpieza de casa'],
        'Lawn Mowing/Lawn Care' => ['lawn mow', 'mow the', 'cortar el césped'],
        'Landscaping' => ['landscaping', 'jardiner'],
        'Deck Building/Repair' => ['deck build', 'build a deck', 'deck repair', 'terraza'],
        'Fence Installation/Repair' => ['fence install', 'install a fence', 'fence repair', 'privacy fence', 'cerca', 'reja'],
    ];

    /**
     * The trade this text is asking for, or null when nothing is recognised.
     */
    public static function tradeIn(string $text): ?string
    {
        $haystack = mb_strtolower(trim($text));
        if ($haystack === '') {
            return null;
        }

        foreach (self::TRADE_WORDS as $trade => $words) {
            foreach ($words as $word) {
                if (str_contains($haystack, $word)) {
                    return $trade;
                }
            }
        }

        return null;
    }

    /**
     * The trade being asked for, when it is CERTAIN this contractor does not sell it. Null means "let it through",
     * including every uncertain case.
     */
    /** @param list<string> $trades what the contractor sells */
    public static function outOfScope(array $trades, string ...$texts): ?string
    {

        // Nothing listed yet, or a generalist: nothing to refuse.
        if ($trades === [] || in_array('Handyman Services', $trades, true)) {
            return null;
        }

        foreach ($texts as $text) {
            $asked = self::tradeIn($text);
            if ($asked !== null) {
                return in_array($asked, $trades, true) ? null : $asked;
            }
        }

        return null;
    }
}
