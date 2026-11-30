<?php

declare(strict_types=1);

namespace App\Http\Resources\Api;

use App\Http\Resources\Resource;
use App\Models\AppInvoice;
use Illuminate\Http\Request;
use Override;

/**
 * @mixin AppInvoice
 */
final class AppInvoiceResource extends Resource
{
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_id' => $this->client_id,
            'job_client_id' => $this->job_client_id,
            'customer_client_id' => $this->customer_client_id,
            'status' => $this->status,
            'total_cents' => $this->total_cents,
            'items' => $this->items,
            'tax_rate' => $this->tax_rate,
            'discount_cents' => $this->discount_cents,
            'notes' => $this->notes,
            'due_at' => $this->due_at?->toIso8601String(),
            'pdf_url' => $this->pdf_url,
            'sent_at' => $this->sent_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'updated_at_ms' => $this->updated_at_ms,
            'deleted' => $this->trashed(),
        ];
    }
}
