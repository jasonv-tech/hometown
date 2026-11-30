<?php

declare(strict_types=1);

namespace App\Support\Ai;

/**
 * What the customer's messages mean, as the model read them.
 */
final readonly class CustomerTurn
{
    public const string ONLY_WHEN_OR_YES = 'only_when_or_yes';

    public const string SAME_JOB = 'same_job';

    public const string GIVES_THE_SIZE = 'gives_the_size';

    public const string CHANGES_THE_WORK = 'changes_the_work';

    public const string ANOTHER_JOB = 'another_job';

    public const string NO_JOB_YET = 'no_job_yet';

    /**
     * @param  array<int, string>  $jobs  what each customer message does to the job, by its position among the customer's messages
     */
    public function __construct(
        public string $language,
        public bool $asksForTimes,
        public bool $asksAboutThisWeek,
        public bool $sizeAsked,
        public bool $cannotMeasure,
        public array $jobs,
    ) {}

    /** Whether this message can change the price: a size, a scope or another job, or a message the reading did not cover. */
    public function mayChangeTheJob(int $message): bool
    {
        return ! in_array($this->jobs[$message] ?? null, [self::ONLY_WHEN_OR_YES, self::SAME_JOB, self::NO_JOB_YET], true);
    }

    /** Whether this message left the work itself as it was: nothing, a detail or a size. */
    public function keepsTheWork(int $message): bool
    {
        return in_array($this->jobs[$message] ?? null, [self::ONLY_WHEN_OR_YES, self::SAME_JOB, self::GIVES_THE_SIZE], true);
    }

    /**
     * The same reading, with what earlier turns read of the messages that have left this one's window.
     *
     * @param  array<int, string>  $earlier
     */
    public function withEarlier(array $earlier): self
    {
        return new self($this->language, $this->asksForTimes, $this->asksAboutThisWeek, $this->sizeAsked, $this->cannotMeasure, $this->jobs + $earlier);
    }
}
