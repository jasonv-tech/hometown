<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ChatThread;
use App\Models\Customer;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Persists what the assistant learns about a customer as soon as it learns it, instead of only when a job gets booked.
 * More in docs/internal/audit/LeadCaptureService.md.
 */
class LeadCaptureService
{
    public const string META_SERVICE = 'lead_service_title';

    public const string META_PRICE_RANGE = 'lead_price_range';

    public const string META_PRICE_MIN = 'lead_price_min';

    public const string META_PRICE_MAX = 'lead_price_max';

    /**
     * @param  array<string, mixed>  $ai  The assistant's parsed reply for this turn.
     * @param  array<string, mixed>  $ctx  The thread's rolling tool_context.
     */
    public function capture(ChatThread $thread, array $ai, array $ctx = []): void
    {
        try {
            $this->captureCustomer($thread, $ai, $ctx);
            $this->captureService($thread, $ai, $ctx);
        } catch (Throwable $throwable) {
            // Never let lead bookkeeping break a reply the customer is waiting on.
            Log::warning('[LeadCapture] skipped: '.$throwable->getMessage(), ['thread' => $thread->id]);
        }
    }

    /** The figure the customer was quoted, with its bounds written together. */
    public function recordPrice(ChatThread $thread, string $range, ?float $min, ?float $max): void
    {
        $range = trim($range);
        if ($range === '') {
            return;
        }

        $thread->setMeta(self::META_PRICE_RANGE, $range);
        foreach ([self::META_PRICE_MIN => $min, self::META_PRICE_MAX => $max] as $meta => $value) {
            if ($value === null) {
                $thread->deleteMeta($meta);
            } else {
                $thread->setMeta($meta, (string) $value);
            }
        }
    }

    /** No price on the lead card, for a new job the engine could not price. */
    public function forgetPrice(ChatThread $thread): void
    {
        foreach ([self::META_PRICE_RANGE, self::META_PRICE_MIN, self::META_PRICE_MAX] as $meta) {
            $thread->deleteMeta($meta);
        }
    }

    /** @param array<string, mixed> $ai
     * @param array<string, mixed> $ctx */
    private function captureCustomer(ChatThread $thread, array $ai, array $ctx): void
    {
        $customerId = Typed::int($thread->getMeta('sms_customer_id'));
        $customer = $thread->origin_type === 'sms' && Typed::filled($thread->getMeta('sms_is_self')) === null && $customerId !== 0 ? Customer::query()->find($customerId) : null;
        if (! $customer instanceof Customer) {
            return;
        }

        $this->fillName($customer, $ai, $ctx);
        $pro = User::query()->find(Typed::int($thread->getMeta('sms_contractor_user_id'))) ?? $customer->company?->owner;
        $this->fillAddress($customer, $ai, $ctx, $pro);
    }

    /** @param array<string, mixed> $ai
     * @param array<string, mixed> $ctx */
    private function fillName(Customer $customer, array $ai, array $ctx): void
    {
        // Only while blank, so a hand-edited name is never overwritten.
        $name = trim(Typed::string(data_get($ai, 'all_data.customer_name', $ctx['customer_name'] ?? '')));
        if (trim($customer->first_name.$customer->last_name) !== '' || $name === '') {
            return;
        }

        $parts = explode(' ', (string) preg_replace('/\s+/', ' ', $name), 2);
        $customer->forceFill(['first_name' => $parts[0], 'last_name' => $parts[1] ?? ''])->save();
    }

    /**
     * Only while blank, so a hand-edited address is never overwritten, and
     * never the pro's own. One that holds the pro's own counts as blank: only
     * the assistant ever wrote it there (see {@see OwnAddress}).
     *
     * @param  array<string, mixed>  $ai  what the assistant read from the chat, the address among it
     * @param  array<string, mixed>  $ctx  the thread's context, where the address may already be
     */
    private function fillAddress(Customer $customer, array $ai, array $ctx, ?User $pro): void
    {
        $current = ($customer->primary_address_id ?? 0) !== 0 ? $customer->primaryAddress : null;
        if (($current !== null) && ($pro?->ownsAddress($current->line1) !== true)) {
            return;
        }

        $attrs = $this->addressAttributes($ai['normalized_address'] ?? $ctx['normalized_address'] ?? null);
        if ($attrs === null || ($pro?->ownsAddress($attrs['line1']) === true)) {
            return;
        }

        if ($current !== null) {
            $current->update($attrs);

            return;
        }

        $address = $customer->addresses()->create($attrs);
        $customer->update(['primary_address_id' => $address->id]);
    }

    /**
     * Number and street when the model split them: its address_line often carries the city and ZIP as well, which
     * then showed twice.
     *
     * @return array{label: string, line1: string, city: mixed, state: mixed, zipcode: mixed, country: mixed, is_default: bool}|null
     */
    private function addressAttributes(mixed $normalized): ?array
    {
        if (! is_array($normalized)) {
            return null;
        }

        $number = Typed::filled($normalized['number'] ?? null);
        $street = Typed::filled($normalized['street'] ?? null);
        $both = trim(Typed::string($number).' '.Typed::string($street));
        $line1 = $number !== null && $street !== null ? $both : trim(Typed::string($normalized['address_line'] ?? $both));
        if ($line1 === '') {
            return null;
        }

        return [
            'label' => 'service',
            'line1' => $line1,
            'city' => $normalized['city'] ?? null,
            'state' => $normalized['state'] ?? null,
            'zipcode' => $normalized['zipcode'] ?? null,
            'country' => $normalized['country'] ?? 'USA',
            'is_default' => true,
        ];
    }

    /**
     * The tentative service and price, mirroring the fallback chain the executor
     * uses when it finally books, so the pending card reads the same as the
     * booked one will.
     *
     * @param  array<string, mixed>  $ai  what the assistant read from the chat, the service among it
     * @param  array<string, mixed>  $ctx  the thread's context, with the listing and quote it reached
     */
    private function captureService(ChatThread $thread, array $ai, array $ctx): void
    {
        $service = trim(Typed::string($ctx['selected_package_title']
            ?? data_get($ctx, 'package.title', data_get($ai, 'package.title', $ai['service_hint']
            ?? $ctx['service_type']
            ?? data_get($ai, 'all_data.service_type', '')))));
        if ($service !== '') {
            $thread->setMeta(self::META_SERVICE, mb_substr($service, 0, 190));
        }

        // The price only when the engine computed it: the model's own JSON could put a figure on the owner's card that
        // the customer was never given. The figure the customer actually read is recorded after the reply is checked,
        // by recordPrice().
        $range = Typed::filled($ctx['price_range'] ?? null);
        if (Typed::flag($ctx['price_is_computed'] ?? null) && $range !== null) {
            $this->recordPrice($thread, $range, is_numeric($ctx['price_min'] ?? null) ? Typed::float($ctx['price_min']) : null, is_numeric($ctx['price_max'] ?? null) ? Typed::float($ctx['price_max']) : null);
        }
    }
}
