<?php

declare(strict_types=1);

namespace App\Http\Resources\Contractor;

use App\Http\Resources\Resource;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Http\Request;
use Override;

/**
 * @mixin Invoice
 */
final class InvoiceResource extends Resource
{
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->status,
            'currency' => $this->currency,
            'subtotal' => (float) $this->subtotal,
            'tax' => (float) $this->tax,
            'total' => (float) $this->total,
            'notes' => $this->notes,
            'issued_at' => $this->issued_at?->toIso8601String(),
            'due_at' => $this->due_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'appointment_id' => $this->appointment_id,
            'client' => $this->whenLoaded('user', fn (): array => [
                'id' => $this->user?->id,
                'first_name' => $this->user?->first_name,
                'last_name' => $this->user?->last_name,
                'email' => $this->user?->email,
                'phone' => $this->user?->phone,
            ]),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn (InvoiceItem $i): array => [
                'id' => $i->id,
                'description' => $i->description,
                'quantity' => (float) $i->quantity,
                'unit_price' => (float) $i->unit_price,
                'amount' => (float) $i->amount,
            ])->all()),
        ];
    }
}
