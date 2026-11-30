<?php

declare(strict_types=1);

namespace App\Http\Resources\Crm;

use App\Http\Resources\Resource;
use App\Models\Company;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\Models\QuoteSignature;
use App\Services\Crm\SignatureService;
use App\Support\Typed;
use Illuminate\Http\Request;
use Override;

/**
 * What the customer sees at /q/{token}, and nothing else. The page was handed the whole quote with its company,
 * customer and signature, so the pro's internal notes, the company's funds and revenue and the customer's churn risk
 * and notes were in its HTML. A field reaches the customer only if it is listed here.
 *
 * @mixin Quote
 */
final class PublicQuoteResource extends Resource
{
    private bool $preview = false;

    private bool $withSignatureImage = false;

    /** The pro who owns the quote is looking at their own link. */
    public function asPreview(bool $preview = true): self
    {
        $this->preview = $preview;

        return $this;
    }

    /**
     * The signature image is returned in the response to the approval, so the customer sees what they signed, and to
     * the pro on their own quote. The link is shared by email and does not expire, so anyone else who opens it later
     * sees the name and the time, not the image.
     */
    public function withSignatureImage(): self
    {
        $this->withSignatureImage = true;

        return $this;
    }

    #[Override]
    public function toArray(Request $request): array
    {
        $company = $this->company;
        $customer = $this->customer;
        $signature = $this->signature;

        return [
            'token' => $this->approval_token,
            'number' => $this->number,
            'state' => $this->customerState(),
            'preview' => $this->preview,
            'issued_at' => ($this->sent_at ?? $this->created_at)?->toIso8601String(),
            'valid_until' => $this->valid_until?->toDateString(),
            'days_left' => $this->daysLeftToApprove(),
            'approved_at' => $this->approved_at?->toIso8601String(),
            'declined_at' => $this->declined_at?->toIso8601String(),
            'currency' => $this->currency ?? 'USD',
            'subtotal_cents' => (int) $this->subtotal_cents,
            'discount_cents' => (int) $this->discount_cents,
            'tax_cents' => (int) $this->tax_cents,
            'tax_rate' => $this->tax_rate === null ? null : (float) $this->tax_rate,
            // Tax falls on the taxable lines only, so the rate is shown with its base.
            'taxable_cents' => Typed::int($this->items->where('taxable', true)->sum('line_total_cents')),
            'total_cents' => (int) $this->total_cents,
            'deposit_cents' => (int) $this->deposit_cents,
            'terms' => $this->terms,
            'company' => $this->businessOf($company),
            'customer' => ['name' => $customer?->full_name, 'email' => $customer?->email],
            'items' => $this->items->map(fn (QuoteItem $item): array => [
                'id' => $item->id,
                'description' => $item->description,
                'quantity' => (float) $item->quantity,
                'unit_price_cents' => (int) $item->unit_price_cents,
                'line_total_cents' => (int) $item->line_total_cents,
            ])->all(),
            'signature' => $signature === null ? null : $this->signatureOf($signature),
        ];
    }

    /**
     * The business line and inbox, never the owner's own: the page says who will reach out when neither is listed.
     *
     * @return array<string, string|null>
     */
    private function businessOf(?Company $company): array
    {
        return [
            'name' => $company?->name,
            'logo_url' => $company?->logo_url,
            'brand_color' => $company?->brand_color,
            'phone' => $company?->publicPhone(),
            'email' => Typed::filled($company?->business_email),
            'website' => $company?->website,
        ];
    }

    /** @return array{name: string, signed_at: string|null, image: string|null} */
    private function signatureOf(QuoteSignature $signature): array
    {
        return [
            'name' => $signature->signed_by_name,
            'signed_at' => $signature->signed_at?->toIso8601String(),
            'image' => $this->withSignatureImage ? resolve(SignatureService::class)->dataUri($signature) : null,
        ];
    }
}
