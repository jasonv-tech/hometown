<?php

declare(strict_types=1);

namespace Hometown\IntelligenceStub\Community;

use App\Contracts\Ai\AiTaskContract;
use Override;

/** The open edition's tasks without a model: a greeting and a plain project plan; every other task is off. */
final class CommunityTaskRunner implements AiTaskContract
{
    /** @param array<string, mixed> $input */
    #[Override]
    public function run(string $task, array $input): mixed
    {
        return match ($task) {
            self::CHAT_GREETING => ['greeting' => 'Hi! Tell us about the job and the pro will get back to you.'],
            self::PROJECT_PLAN => ['steps' => ['Describe the work and where it is.', 'Share photos if you have them.', 'Agree on a day with the pro.']],
            default => null,
        };
    }
}
