<?php

declare(strict_types=1);

namespace Tests\Feature\Community\Concerns;

use App\Contracts\Ai\AiTaskContract;
use Override;

/** An edition with no model behind it: every task answers null. */
trait NoAssistant
{
    private function withoutAnAssistant(): void
    {
        $this->app->instance(AiTaskContract::class, new class implements AiTaskContract
        {
            /** @param array<string, mixed> $input */
            #[Override]
            public function run(string $task, array $input): mixed
            {
                return null;
            }
        });
    }
}
