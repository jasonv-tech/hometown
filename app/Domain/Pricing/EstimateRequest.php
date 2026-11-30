<?php

declare(strict_types=1);

namespace App\Domain\Pricing;

/**
 * One estimate asked for: a description of the job, or the conversation so far,
 * or photos (as data URLs), in a region, currency and language.
 */
final readonly class EstimateRequest
{
    /** Longest text the extractor reads; older messages go first. */
    public const int MAX_CHARS = 6000;

    /**
     * @param  list<array{role: string, content: string}>  $messages  role customer or assistant
     * @param  list<string>  $images  data URLs
     */
    public function __construct(
        public ?string $text = null,
        public array $messages = [],
        public array $images = [],
        public ?int $crewOverride = null,
        public bool $includeExtras = true,
    ) {}

    /** The job as the extractor reads it: the conversation in order, cut from the oldest end. */
    public function conversation(?string $fromPhotos = null): string
    {
        $lines = [];
        foreach ($this->messages as $message) {
            $who = ($message['role'] ?? '') === 'assistant' ? 'Business' : 'Customer';
            $lines[] = $who.': '.trim((string) ($message['content'] ?? ''));
        }

        if ($this->text !== null && trim($this->text) !== '') {
            $lines[] = 'Customer: '.trim($this->text);
        }

        if ($fromPhotos !== null && trim($fromPhotos) !== '') {
            $lines[] = 'Customer (what the photos show): '.trim($fromPhotos);
        }

        while (count($lines) > 1 && mb_strlen(implode("\n", $lines)) > self::MAX_CHARS) {
            array_shift($lines);
        }

        return mb_substr(implode("\n", $lines), -self::MAX_CHARS);
    }
}
