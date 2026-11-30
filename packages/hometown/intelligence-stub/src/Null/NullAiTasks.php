<?php

declare(strict_types=1);

namespace Hometown\IntelligenceStub\Null;

use App\Contracts\Ai\AiTaskContract;
use Override;

/** The open edition's AiTaskContract: answers as if no assistant were configured. */
final class NullAiTasks implements AiTaskContract
{
    /** @param array<string, mixed> $input */
    #[Override]
    public function run(string $task, array $input): mixed
    {
        return null;
    }
}
