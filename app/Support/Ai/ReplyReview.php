<?php

declare(strict_types=1);

namespace App\Support\Ai;

/**
 * What the model found in a draft reply, sentence by sentence.
 */
final readonly class ReplyReview
{
    public const array FLAGS = [
        'repeats_a_question',
        'second_question',
        'asks_for_phone',
        'asks_for_zip',
        'asks_for_size',
        'promises_to_come_back',
        'counts_pros',
        'offers_booking',
        'asks_when_without_times',
        'empty_opener',
        'idle_disclaimer',
        'repeats_the_company_line',
        'says_price_still_needed',
        'waits_for_an_answer',
        'repeats_an_earlier_sentence',
        'asks_about_a_time',
        'repeats_what_they_said',
        'names_work_left_out',
    ];

    /**
     * @param  list<string>  $sentences  the draft as it was sent for review
     * @param  array<int, list<string>>  $flags  by sentence position
     */
    public function __construct(
        public array $sentences,
        public array $flags,
        public string $language,
    ) {}

    public function has(int $sentence, string $flag): bool
    {
        return in_array($flag, $this->flags[$sentence] ?? [], true);
    }
}
