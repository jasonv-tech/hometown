<?php

declare(strict_types=1);

namespace Tests\Support\Fakes;

use App\Notifications\PushNotifier;
use Override;

/** Pushes kept instead of sent: who they went to, their title and their body. */
final class RecordingPush extends PushNotifier
{
    /** @var list<array{tokens: list<string>, title: string, body: string}> */
    public array $calls = [];

    #[Override]
    public function send(array $tokens, string $title, string $body, array $data = [], bool $dataOnly = false): int
    {
        $this->calls[] = ['tokens' => $tokens, 'title' => $title, 'body' => $body];

        return count($tokens);
    }

    public function pushedTo(string $token, string $titleContains): bool
    {
        return array_any($this->calls, static fn (array $c): bool => in_array($token, $c['tokens'], true) && str_contains($c['title'], $titleContains));
    }
}
