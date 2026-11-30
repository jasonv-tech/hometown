<?php

declare(strict_types=1);

namespace App\Support\Ai;

/** What the customer already confirmed, as the assistant is told it, and how to tell they want to change it. */
final class ConfirmedFacts
{
    /** The facts a customer can say they want to change. */
    private const array CHANGEABLE = ['address', 'service_type', 'ceiling_height', 'materials_provided', 'preferred_time', 'budget'];

    private const array CHANGE_WORDS = ['change', 'update', 'modify', 'different', 'wrong', 'correct', 'fix', 'actually', 'mistake'];

    private const array LABELS = [
        'address' => 'Service Address',
        'service_type' => 'Service Type',
        'ceiling_height' => 'Ceiling Height',
        'materials_provided' => 'Materials Provided by Customer',
        'preferred_contractor' => 'Selected Contractor',
        'budget' => 'Budget/Price',
        'preferred_time' => 'Preferred Time',
    ];

    /** @param  array<string, array{value: string, confirmed_at: mixed, source: string, message_id: int}>  $facts */
    public static function asPrompt(array $facts): string
    {
        if ($facts === []) {
            return '';
        }

        $lines = array_map(static fn (string $field, array $fact): string => '- '.self::label($field).": {$fact['value']}", array_keys($facts), $facts);

        return "[CONFIRMED INFORMATION - DO NOT ASK AGAIN]\n".implode("\n", $lines)."\n"
            ."\n[RULE: Do not ask for confirmation of the above information unless the user explicitly wants to change it or mentions updating their details.]";
    }

    /** The fact a message names together with a word of change ("change the address"), if any. */
    public static function changeIn(string $message): ?string
    {
        $lower = strtolower($message);
        $changing = array_any(self::CHANGE_WORDS, static fn (string $word): bool => str_contains($lower, $word));
        if (! $changing) {
            return null;
        }

        foreach (self::CHANGEABLE as $field) {
            if (str_contains($lower, str_replace('_', ' ', $field))) {
                return $field;
            }
        }

        return null;
    }

    public static function label(string $field): string
    {
        return self::LABELS[$field] ?? ucwords(str_replace('_', ' ', $field));
    }
}
