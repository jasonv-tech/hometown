<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

/** Spanish or English for a text message: Spanish letters, inverted marks or common Spanish words say es. */
final class TextLanguage
{
    private const array SPANISH_WORDS = [
        'hola', 'gracias', 'necesito', 'quiero', 'cuando', 'cuánto', 'cuanto', 'precio', 'cita', 'por favor',
        'buenas', 'días', 'dias', 'tienes', 'puedes', 'servicio', 'para', 'mañana', 'manana',
    ];

    public static function guess(string $text): string
    {
        if (preg_match('/[áéíóúñ¿¡]/iu', $text) === 1) {
            return 'es';
        }

        $padded = ' '.mb_strtolower($text).' ';
        foreach (self::SPANISH_WORDS as $word) {
            if (str_contains($padded, ' '.$word.' ')) {
                return 'es';
            }
        }

        return 'en';
    }
}
