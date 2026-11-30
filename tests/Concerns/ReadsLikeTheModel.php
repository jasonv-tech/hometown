<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\Contracts\Services\AiClientContract;
use App\Enums\AiPurpose;
use App\Support\Ai\AiCall;
use App\Support\Ai\AiResponse;
use App\Support\Typed;
use Override;
use Tests\TestCase;

/**
 * Answers the conversation reading and the reply review as the test says the model would.
 */
trait ReadsLikeTheModel
{
    /** @var array<array-key, string> what each customer message does to the job, by its words; the rest read as same_job */
    protected array $means = [];

    /** @var array<string, mixed> about the latest message and the job (asks_for_times, size_asked, language...) */
    protected array $turnFacts = [];

    /** @var array<string, list<string>> review flags for any draft sentence holding these words */
    protected array $flags = [];

    /** @return array<string, mixed> */
    public function readingFor(string $transcript): array
    {
        preg_match_all('/^\[(C\d+)\] Customer: (.*)$/m', $transcript, $found, PREG_SET_ORDER);
        $messages = array_map(fn (array $m): array => ['id' => $m[1], 'job' => $this->means[trim($m[2])] ?? 'same_job'], $found);

        return array_merge([
            'language' => 'en',
            'asks_for_times' => false,
            'asks_about_this_week' => false,
            'size_asked' => false,
            'cannot_measure' => false,
        ], $this->turnFacts, ['messages' => $messages]);
    }

    /** @return array<string, mixed> */
    public function reviewFor(string $content): array
    {
        preg_match_all('/^\[(\d+)\] (.*)$/m', $content, $found, PREG_SET_ORDER);
        $sentences = [];
        foreach ($found as [, $id, $words]) {
            $flags = [];
            foreach ($this->flags as $needle => $these) {
                if (str_contains($words, $needle)) {
                    array_push($flags, ...$these);
                }
            }

            $sentences[] = ['id' => (int) $id, 'flags' => array_values(array_unique($flags))];
        }

        return ['language' => $this->turnFacts['language'] ?? 'en', 'sentences' => $sentences];
    }

    protected function answerTheReadingAndTheReview(): void
    {
        $test = $this;
        $this->app->extend(AiClientContract::class, static fn (AiClientContract $real): AiClientContract => new readonly class($real, $test) implements AiClientContract
        {
            public function __construct(private AiClientContract $real, private TestCase $test) {}

            #[Override]
            public function chat(AiCall $call): AiResponse
            {
                return match ($call->purpose) {
                    AiPurpose::ConversationReading => $this->answer($this->test->readingFor(Typed::string(data_get($call->payload, 'messages.1.content')))),
                    AiPurpose::ReplyReview => $this->answer($this->test->reviewFor(Typed::string(data_get($call->payload, 'messages.1.content')))),
                    default => $this->real->chat($call),
                };
            }

            #[Override]
            public function chatStream(AiCall $call): AiResponse
            {
                return $this->real->chatStream($call);
            }

            #[Override]
            public function responses(AiCall $call): AiResponse
            {
                return $this->real->responses($call);
            }

            #[Override]
            public function moderation(AiCall $call): AiResponse
            {
                return $this->real->moderation($call);
            }

            private function answer(mixed $json): AiResponse
            {
                $body = ['choices' => [['message' => ['content' => (string) json_encode($json)]]]];

                return new AiResponse(200, $body, (string) json_encode($body), null, 'test');
            }
        });
    }
}
