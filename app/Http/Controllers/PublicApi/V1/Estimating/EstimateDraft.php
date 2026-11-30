<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1\Estimating;

use App\Models\Platform\ApiEstimate;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiTenant;
use DateTimeInterface;

/** One estimate request after its input was read: who asks, what was said, where it is priced, and the row it starts. */
final readonly class EstimateDraft
{
    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @param  array{urls: list<string>, kept: list<array{sha256: string, mime: string, bytes: int}>}  $photos
     * @param  array{0: string, 1: string, 2: string}  $where  region, currency and locale
     * @param  array{crew_size?: int|null, include_extras?: bool|null, hourly_rate?: float|int|string|null}  $options
     * @param  array{api_tenant_id: int, api_key_id: int, environment: string, region_code: string, currency: string, locale: string, input_kind: string, input_text: string|null, input_messages: list<array{role: string, content: string}>|null, input_images: list<array{sha256: string, mime: string, bytes: int}>|null, input_hash: string, parent_estimate_id: int|null, api_tenant_customer_id: int|null, idempotency_key: string|null, metadata: mixed, expires_at: DateTimeInterface}  $row  the columns every estimate of this request starts with
     */
    public function __construct(
        public ApiTenant $tenant,
        public ApiKey $key,
        public ?string $text,
        public array $messages,
        public array $photos,
        public array $where,
        public array $options,
        public ?ApiEstimate $parent,
        public bool $async,
        public array $row,
    ) {}

    /** All the customer said, for content review and the input hash. */
    public function said(): string
    {
        return self::words($this->text, $this->messages);
    }

    /** @param list<array{role: string, content: string}> $messages */
    public static function words(?string $text, array $messages): string
    {
        return trim(implode("\n", [...array_column($messages, 'content'), (string) $text]));
    }
}
