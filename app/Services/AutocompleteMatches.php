<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Typed;
use Illuminate\Support\Str;

/**
 * The phrases that contain what was typed, each once whatever its case, in the order found.
 *
 * @phpstan-import-type Suggestion from AutocompleteService
 */
final class AutocompleteMatches
{
    /** @var list<Suggestion> */
    private array $found = [];

    /** @var array<string, true> */
    private array $seen = [];

    public function __construct(private readonly string $query) {}

    /** @param  list<mixed>  $phrases */
    public function add(array $phrases, string $type, string $source): void
    {
        foreach ($phrases as $phrase) {
            $text = Typed::string($phrase);
            $key = Str::lower($text);
            if (Str::contains($key, $this->query) && ! isset($this->seen[$key])) {
                $this->found[] = ['text' => $text, 'type' => $type, 'source' => $source];
                $this->seen[$key] = true;
            }
        }
    }

    /**
     * What starts with the query first, the rest after it, each group in the order found.
     *
     * @return list<Suggestion>
     */
    public function ranked(): array
    {
        $found = $this->found;
        usort($found, fn (array $a, array $b): int => (int) ! Str::startsWith(Str::lower($a['text']), $this->query) <=> (int) ! Str::startsWith(Str::lower($b['text']), $this->query));

        return $found;
    }
}
