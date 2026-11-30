<?php

declare(strict_types=1);

namespace App\Services\Platform;

use App\Contracts\Services\AiClientContract;
use App\Enums\AiPurpose;
use App\Exceptions\PublicApi\Problem;
use App\Support\Ai\AiCall;
use Throwable;

/**
 * Text and photos are checked by OpenAI's moderation, in one call, before anything is
 * priced or described. A flagged request is refused (422 content_rejected); a moderation
 * that does not answer stops the call too (503), since the model behind it would not answer.
 */
final readonly class ModerationGate
{
    public function __construct(private AiClientContract $ai) {}

    /** @param  list<string>  $imageUrls  data URLs, as ImageIngest reads them */
    public function allows(string $text, array $imageUrls = []): bool
    {
        if (! config('platform.moderation.enabled') || (trim($text) === '' && $imageUrls === [])) {
            return true;
        }

        try {
            $response = $this->ai->moderation(new AiCall(AiPurpose::Moderation, [
                'model' => config('moderation.text_model', 'omni-moderation-latest'),
                'input' => $imageUrls === [] ? mb_substr($text, 0, 8000) : $this->parts($text, $imageUrls),
            ], timeout: 10));
        } catch (Throwable) {
            throw Problem::make('model_unavailable', 'The estimator is not answering. Try again in a few seconds.', headers: ['Retry-After' => '5']);
        }

        if (! $response->successful()) {
            throw Problem::make('model_unavailable', 'The estimator is not answering. Try again in a few seconds.', headers: ['Retry-After' => '5']);
        }

        return collect((array) $response->json('results'))->doesntContain(fn (mixed $result): bool => data_get($result, 'flagged') === true);
    }

    /**
     * @param  list<string>  $imageUrls
     * @return list<array<string, mixed>>
     */
    private function parts(string $text, array $imageUrls): array
    {
        $parts = trim($text) === '' ? [] : [['type' => 'text', 'text' => mb_substr($text, 0, 8000)]];
        foreach ($imageUrls as $url) {
            $parts[] = ['type' => 'image_url', 'image_url' => ['url' => $url]];
        }

        return $parts;
    }
}
