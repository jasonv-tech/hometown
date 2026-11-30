<?php

declare(strict_types=1);

namespace App\Services\Platform;

use App\Exceptions\PublicApi\Problem;

/**
 * With a test key, input.text starting "sandbox:" never reaches the model: it answers from
 * resources/sandbox/estimates/<version>/, the same body every time but for id, created_at and request_id.
 * The error entries answer their error; async and failed answer 202 and finish in a job, as mode async does.
 */
final class SandboxResponder
{
    public const array ENTRIES = ['priced', 'needs_detail', 'unsupported', 'unclear', 'rate_limited', 'insufficient_credits', 'content_rejected', 'timeout', 'async', 'failed'];

    /** The entries that answer 202 processing and finish in RunApiEstimateJob. */
    public const array ASYNC = ['async', 'failed'];

    public static function isSandbox(?string $text): bool
    {
        return is_string($text) && str_starts_with(trim($text), 'sandbox:');
    }

    public static function entry(string $text): string
    {
        return trim(substr(trim($text), strlen('sandbox:')));
    }

    /** @return array<string, mixed> the estimate body for the entry; for an async entry, the 202 body */
    public function answer(string $text): array
    {
        $entry = self::entry($text);

        return match ($entry) {
            'priced', 'needs_detail', 'unsupported', 'unclear' => $this->fixture($entry),
            'async', 'failed' => $this->fixture('processing'),
            'rate_limited' => throw Problem::make('rate_limited', 'Sandbox: this is what a rate limit looks like.', headers: ['Retry-After' => '17']),
            'insufficient_credits' => throw Problem::make('insufficient_credits', 'Sandbox: this request needs 10 credits; the balance is 0.'),
            'content_rejected' => throw Problem::make('content_rejected', 'Sandbox: this is what rejected content looks like.'),
            'timeout' => throw Problem::make('model_unavailable', 'Sandbox: this is what an estimator timeout looks like.', headers: ['Retry-After' => '2']),
            default => throw Problem::make('validation_failed', "sandbox:{$entry} is not a sandbox entry. Use one of: ".implode(', ', self::ENTRIES).'.', 'input.text', extra: ['errors' => [['param' => 'input.text', 'code' => 'invalid', 'detail' => 'Unknown sandbox entry.']]]),
        };
    }

    /** @return array<string, mixed> how an async entry ends: async prices, failed fails */
    public function finish(string $entry): array
    {
        return $this->fixture($entry === 'failed' ? 'failed' : 'priced');
    }

    /** @return array<string, mixed> */
    private function fixture(string $name): array
    {
        $body = json_decode((string) file_get_contents(resource_path('sandbox/estimates/'.config('platform.current_version').'/'.$name.'.json')), true);

        $fixture = [];
        foreach (is_array($body) ? $body : [] as $field => $value) {
            if (is_string($field)) {
                $fixture[$field] = $value;
            }
        }

        return $fixture;
    }
}
