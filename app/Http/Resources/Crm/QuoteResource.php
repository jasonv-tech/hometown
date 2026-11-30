<?php

declare(strict_types=1);

namespace App\Http\Resources\Crm;

use App\Http\Resources\Resource;
use App\Models\Quote;
use App\Support\Typed;
use Illuminate\Http\Request;
use Override;

/** @mixin Quote */
class QuoteResource extends Resource
{
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'customer_id' => $this->customer_id,
            'deal_id' => $this->deal_id,
            'number' => $this->number,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'status_color' => $this->status?->color(),
            'currency' => $this->currency,
            'subtotal_cents' => $this->subtotal_cents,
            'discount_cents' => $this->discount_cents,
            'tax_cents' => $this->tax_cents,
            'total_cents' => $this->total_cents,
            'deposit_cents' => $this->deposit_cents,
            'tax_rate' => $this->tax_rate,
            'valid_until' => $this->valid_until?->toDateString(),
            'terms' => $this->terms,
            // Signed-in staff and pros only: with nobody signed in, `?->role !== 'user'` was true, and the public
            // approval page returned the notes.
            'internal_notes' => $this->when($request->user() !== null && (($request->user()->is_contractor === true) || $request->user()->role !== 'user'), $this->internal_notes),
            'sent_at' => $this->sent_at?->toISOString(),
            'first_viewed_at' => $this->first_viewed_at?->toISOString(),
            'approved_at' => $this->approved_at?->toISOString(),
            'declined_at' => $this->declined_at?->toISOString(),
            'converted_at' => $this->converted_at?->toISOString(),
            'customer' => $this->whenLoaded('customer', fn (): CustomerResource => new CustomerResource($this->customer)),
            'items' => QuoteItemResource::collection($this->whenLoaded('items')),
            'signature' => $this->whenLoaded('signature'),
            'created_by' => $this->whenLoaded('createdBy', fn (): array => [
                'id' => $this->createdBy?->id,
                'name' => Typed::filled(trim($this->createdBy?->first_name.' '.$this->createdBy?->last_name)),
            ]),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
