<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Support\Typed;

/**
 * The inline form and the deep-link card the assistant can ask the page to show, checked before they go out: a
 * malformed one never reaches the React form, and a link only ever points inside the site.
 */
final class AssistantCards
{
    private const array TONES = ['soft', 'info', 'warning'];

    /**
     * A soft nudge with a link. The assistant writes the words and the address; the address must be a path of ours,
     * never another site and never a javascript: or data: one.
     *
     * @return array{headline: ?string, body: ?string, cta_label: string, cta_url: string, tone: string}|null
     */
    public static function nudge(mixed $payload): ?array
    {
        $url = Typed::string(data_get($payload, 'cta_url'));
        if (! is_array($payload) || ! str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return null;
        }

        $tone = Typed::string($payload['tone'] ?? null, 'soft');

        return [
            'headline' => self::text($payload, 'headline'),
            'body' => self::text($payload, 'body'),
            'cta_label' => self::text($payload, 'cta_label') ?? 'Open',
            'cta_url' => $url,
            'tone' => in_array($tone, self::TONES, true) ? $tone : 'soft',
        ];
    }

    /**
     * A form the assistant asks the customer to fill in; null when it asked for none, or for no usable field.
     *
     * @return array{headline: ?string, description: ?string, fields: non-empty-list<array<string, mixed>>, submit_label: ?string, cancel_label: ?string}|null
     */
    public static function form(mixed $payload): ?array
    {
        $fields = data_get($payload, 'fields');
        $clean = is_array($payload) && is_array($fields) ? array_values(array_filter(array_map(self::field(...), $fields), static fn (?array $field): bool => $field !== null)) : [];
        if (! is_array($payload) || $clean === []) {
            return null;
        }

        return [
            'headline' => self::text($payload, 'headline'),
            'description' => self::text($payload, 'description'),
            'fields' => $clean,
            'submit_label' => self::text($payload, 'submit_label'),
            'cancel_label' => self::text($payload, 'cancel_label'),
        ];
    }

    /** @return array<string, mixed>|null */
    private static function field(mixed $field): ?array
    {
        $key = Typed::filled(data_get($field, 'key'));
        $label = Typed::filled(data_get($field, 'label'));
        if (! is_array($field) || $key === null || $label === null) {
            return null;
        }

        $options = $field['options'] ?? null;

        return [
            'key' => $key,
            'label' => $label,
            'type' => is_string($field['type'] ?? null) ? $field['type'] : 'text',
            'placeholder' => self::text($field, 'placeholder'),
            'helper' => self::text($field, 'helper'),
            'required' => ($field['required'] ?? false) === true,
            'options' => is_array($options) ? array_values(array_filter(array_map(self::option(...), $options), static fn (?array $option): bool => $option !== null)) : null,
            'autocomplete' => self::text($field, 'autocomplete'),
            'pattern' => self::text($field, 'pattern'),
            'inputmode' => self::text($field, 'inputmode'),
        ];
    }

    /** @return array{value: string, label: string}|null */
    private static function option(mixed $option): ?array
    {
        return is_array($option) && isset($option['value'], $option['label'])
            ? ['value' => Typed::string($option['value']), 'label' => Typed::string($option['label'])]
            : null;
    }

    /** @param  array<array-key, mixed>  $payload */
    private static function text(array $payload, string $key): ?string
    {
        return isset($payload[$key]) ? Typed::string($payload[$key]) : null;
    }
}
