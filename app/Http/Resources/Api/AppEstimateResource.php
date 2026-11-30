<?php

declare(strict_types=1);

namespace App\Http\Resources\Api;

use App\Http\Resources\Resource;
use App\Models\AppEstimate;
use Illuminate\Http\Request;
use Override;

/**
 * @mixin AppEstimate
 */
final class AppEstimateResource extends Resource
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
            'service_title' => $this->service_title,
            'service_description' => $this->service_description,
            'labor_total' => $this->labor_total,
            'materials_total' => $this->materials_total,
            'markup_pct' => $this->markup_pct,
            'price_min' => $this->price_min,
            'price_max' => $this->price_max,
            'confidence' => $this->confidence,
            // The material lines the pro edits; without them a phone that pulls the estimate shows a total with no list.
            'materials' => $this->materials,
            'sent_at' => $this->sent_at?->toIso8601String(),
            'updated_at_ms' => $this->updated_at_ms,
            'deleted' => $this->trashed(),
        ];
    }
}
