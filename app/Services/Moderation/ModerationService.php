<?php

declare(strict_types=1);

namespace App\Services\Moderation;

use App\Contracts\Services\AiClientContract;
use App\Enums\AiPurpose;
use App\Models\Moderation\ModerationEvent;
use App\Models\User;
use App\Services\Moderation\Concerns\RemembersVerdicts;
use App\Support\Ai\AiCall;
use App\Support\Ai\AiResponse;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Normalizer;
use Throwable;

/**
 * Pre-publication moderation pipeline for user-generated content. Pipeline order (text): 1. Normalize input → sha256
 * request hash 2. Cache lookup on identical recent submissions 3. OpenAI Moderation API (omni-moderation-latest) 4.
 * Tiered category thresholds 5. More in docs/internal/audit/ModerationService.md.
 */
class ModerationService
{
    use RemembersVerdicts;

    public function __construct(private readonly ?AiClientContract $ai = null) {}

    public function isEnabled(): bool
    {
        return (bool) config('moderation.enabled', true);
    }

    /**
     * Moderate a free-form text snippet. Used standalone (e.g. profile bio
     * updates) as well as orchestrated by moderate().
     */
    public function moderateText(string $text, ?User $author = null, ?Model $content = null): ModerationResult
    {
        if (! $this->isEnabled()) {
            return ModerationResult::flagged('moderation_disabled');
        }

        $normalized = $this->normalize($text);
        $hash = hash('sha256', $normalized);

        if (($cached = $this->cacheLookup($hash)) instanceof ModerationEvent) {
            return $this->fromEvent($cached);
        }

        $start = microtime(true);
        $apiResponse = $this->callOpenAiModeration($normalized);
        $latencyMs = (int) ((microtime(true) - $start) * 1000);

        if ($apiResponse === null) {
            return $this->unanswered($this->about($content, $author, false), $hash, $latencyMs);
        }

        $classifications = $apiResponse['category_scores'];

        return $this->judged($this->about($content, $author, false), $classifications, ModerationVerdict::forText($classifications, $normalized), $hash, $latencyMs);
    }

    /**
     * Moderate an image asset on a configured filesystem disk.
     */
    public function moderateImage(string $path, string $disk = 'local', ?User $author = null, ?Model $content = null): ModerationResult
    {
        if (! $this->isEnabled()) {
            return ModerationResult::flagged('moderation_disabled');
        }

        $hash = $this->imageHash($path, $disk);

        if ($hash !== null && (($cached = $this->cacheLookup($hash)) instanceof ModerationEvent)) {
            return $this->fromEvent($cached);
        }

        $start = microtime(true);
        $apiResponse = $this->callImageJudge($path, $disk);
        $latencyMs = (int) ((microtime(true) - $start) * 1000);

        if ($apiResponse === null) {
            return $this->unanswered($this->about($content, $author, true), $hash, $latencyMs);
        }

        return $this->judged($this->about($content, $author, true), $apiResponse, ModerationVerdict::forImage($apiResponse), $hash, $latencyMs);
    }

    // Internals

    protected function normalize(string $text): string
    {
        $text = strip_tags($text);
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim(Typed::filled(Normalizer::normalize($text, Normalizer::FORM_C)) ?? $text);
    }

    /** @return array{category_scores: array<array-key, float>, flagged: bool}|null */
    protected function callOpenAiModeration(string $text): ?array
    {
        try {
            $response = $this->ai()->moderation(new AiCall(AiPurpose::Moderation, [
                'model' => config('moderation.text_model', 'omni-moderation-latest'),
                'input' => $text,
            ], timeout: 30));

            if (! $response->successful()) {
                Log::warning('[ModerationService] OpenAI moderation failed', [
                    'status' => $response->status(),
                    'body' => substr($response->body(), 0, 500),
                ]);

                return null;
            }

            $result = $response->json('results.0');
            if (! is_array($result)) {
                return null;
            }

            $scores = $result['category_scores'] ?? [];

            return [
                'category_scores' => is_array($scores) ? array_map(Typed::float(...), $scores) : [],
                'flagged' => ($result['flagged'] ?? false) === true,
            ];
        } catch (Throwable $throwable) {
            Log::warning('[ModerationService] OpenAI moderation exception', ['error' => $throwable->getMessage()]);

            return null;
        }
    }

    /** @return array<array-key, float>|null */
    protected function callImageJudge(string $path, string $disk): ?array
    {
        try {
            $storage = Storage::disk($disk);
            if (! $storage->exists($path)) {
                Log::warning('[ModerationService] Image not found', ['path' => $path, 'disk' => $disk]);

                return null;
            }

            $bytes = $storage->get($path);
            if ($bytes === null) {
                return null;
            }

            [$rubric, $response] = $this->askTheJudge($storage, $path, $bytes);

            if (! $response->successful()) {
                Log::warning('[ModerationService] Image judge failed', [
                    'status' => $response->status(),
                    'body' => substr($response->body(), 0, 500),
                ]);

                return null;
            }

            $raw = $response->json('choices.0.message.content');
            if (! is_string($raw)) {
                return null;
            }

            $decoded = json_decode($raw, true);
            if (! is_array($decoded)) {
                return null;
            }

            return $this->scoresFrom($decoded, $rubric);
        } catch (Throwable $throwable) {
            Log::warning('[ModerationService] Image judge exception', ['error' => $throwable->getMessage()]);

            return null;
        }
    }

    protected function ai(): AiClientContract
    {
        return $this->ai ?? resolve(AiClientContract::class);
    }

    /**
     * Who and what an event is about, and which judge it went to.
     *
     * @return array<string, mixed>
     */
    private function about(?Model $content, ?User $author, bool $image): array
    {
        return [
            'content' => $content,
            'author_id' => $author?->id,
            'type' => $image ? ModerationEvent::TYPE_IMAGE : ModerationEvent::TYPE_TEXT,
            'provider' => $image ? 'openai_vision' : 'openai_moderation',
            'model' => config($image ? 'moderation.image_model' : 'moderation.text_model'),
        ];
    }

    /**
     * The judge's verdict, recorded and returned.
     *
     * @param  array<string, mixed>  $about
     * @param  array<array-key, float>  $classifications
     */
    private function judged(array $about, array $classifications, ModerationVerdict $verdict, ?string $hash, int $latencyMs): ModerationResult
    {
        $event = $this->writeEvent([
            ...$about,
            'score' => $this->highest($classifications),
            'classifications' => $classifications,
            'flags' => $verdict->flags,
            'action' => $verdict->action,
            'severity' => $verdict->severity,
            'request_hash' => $hash,
            'latency_ms' => $latencyMs,
        ]);

        return new ModerationResult(
            action: $verdict->action,
            severity: $verdict->severity,
            classifications: $classifications,
            flags: $verdict->flags,
            eventId: $event->id,
            reason: $verdict->reason,
        );
    }

    /**
     * A judge that did not answer holds the content for review and records why. Images wait the same as text, and
     * SweepPendingModerationJob asks the judge again every two hours; approving them here once put images nobody had
     * looked at in the feed.
     *
     * @param  array<string, mixed>  $about
     */
    private function unanswered(array $about, ?string $hash, int $latencyMs): ModerationResult
    {
        $event = $this->writeEvent([
            ...$about,
            'score' => null,
            'classifications' => [],
            'flags' => ['provider_unavailable'],
            'action' => ModerationEvent::ACTION_FLAGGED,
            'severity' => ModerationEvent::SEVERITY_MEDIUM,
            'request_hash' => $hash,
            'latency_ms' => $latencyMs,
        ]);

        return ModerationResult::flagged('provider_unavailable', ['provider_unavailable'], [], $event->id);
    }

    /**
     * The image and the rubric sent to the model.
     *
     * @return array{array{}, AiResponse}
     */
    private function askTheJudge(FilesystemAdapter $storage, string $path, string $bytes): array
    {
        $mime = Typed::filled($storage->mimeType($path)) ?? 'image/jpeg';
        $b64 = base64_encode($bytes);
        $dataUrl = "data:{$mime};base64,{$b64}";

        $rubric = array_keys((array) config('moderation.image_rubric', []));
        $rubricKeys = implode(', ', array_map(fn (int|string $k): string => '"'.$k.'"', $rubric));

        $system = 'You are a strict but fair image moderation judge for a contractor community platform. '.
            'Memes and tradesperson humor are common — do not over-flag construction tools or banter. '.
            'However: zero tolerance for sexual content involving minors (csam), explicit gore, or hate symbols. '.
            // Jason, 18 Nov: a sign a pro made for a business was refused for its phone number. A business's own
            // details are what a sign is for; a private person's details are not.
            'pii_exposed means a private person\'s details are readable: a customer\'s name with their home address, '.
            'a personal phone or email, an ID, a bank card, or a document, invoice or text conversation with someone\'s data. '.
            'A business\'s own name, logo, phone, email, website or address on a sign, banner, vehicle wrap, yard sign, '.
            'flyer, business card, storefront or ad is advertising, not pii: score pii_exposed 0 for it. '.
            "Return ONLY a JSON object with these exact numeric keys (each in [0,1]): {$rubricKeys}. ".
            'No prose, no explanation, no extra keys.';

        $user = [
            ['type' => 'text', 'text' => 'Score this image on the rubric. JSON only.'],
            ['type' => 'image_url', 'image_url' => ['url' => $dataUrl]],
        ];

        $response = $this->ai()->chat(new AiCall(AiPurpose::Moderation, [
            'model' => config('moderation.image_model'),
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
            'temperature' => 0,
            'response_format' => ['type' => 'json_object'],
        ], timeout: 30));

        return [$rubric, $response];
    }

    /**
     * The judge's score for each category of the rubric, or none when one is missing.
     *
     * @param  array<mixed, mixed>  $decoded
     * @param  list<int|string>  $rubric
     * @return array<array-key, float>|null
     */
    private function scoresFrom(array $decoded, array $rubric): ?array
    {
        // Normalize all values to floats
        $out = [];
        foreach ($decoded as $k => $v) {
            if (is_numeric($v)) {
                $out[$k] = max(0.0, min(1.0, (float) $v));
            }
        }

        // Every category of the rubric, or no verdict: an answer that leaves out csam is not a clean bill of health.
        $missing = array_values(array_diff($rubric, array_keys($out)));
        if ($missing !== []) {
            Log::warning('[ModerationService] Image judge left categories out', ['missing' => $missing]);

            return null;
        }

        return $out;
    }

    /**
     * @param  array<array-key, float>  $scores
     */
    private function highest(array $scores): float
    {
        return $scores === [] ? 0.0 : max($scores);
    }
}
