<?php

declare(strict_types=1);

namespace App\Http\Resources\Crm;

use App\Http\Resources\Resource;
use App\Models\Deal;
use App\Support\Typed;
use Illuminate\Http\Request;
use Override;

/** @mixin Deal */
class DealResource extends Resource
{
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'customer_id' => $this->customer_id,
            'lead_id' => $this->lead_id,
            'title' => $this->title,
            'description' => $this->description,
            'stage' => $this->stage?->value,
            'stage_label' => $this->stage?->label(),
            'stage_color' => $this->stage?->color(),
            'stage_changed_at' => $this->stage_changed_at?->toISOString(),
            'expected_close_at' => $this->expected_close_at?->toDateString(),
            'expected_close_date' => $this->expected_close_at?->toDateString(),
            'company' => $this->whenLoaded('company', fn (): array => [
                'id' => $this->company?->id,
                'name' => $this->company?->name,
            ]),
            'value_cents' => $this->value_cents,
            'probability' => $this->probability,
            'weighted_value_cents' => $this->weighted_value_cents,
            'lost_reason' => $this->lost_reason,
            'owner_user_id' => $this->owner_user_id,
            'customer' => $this->whenLoaded('customer', fn (): CustomerResource => new CustomerResource($this->customer)),
            'owner' => $this->whenLoaded('owner', fn (): array => [
                'id' => $this->owner?->id,
                'name' => Typed::filled(trim($this->owner?->first_name.' '.$this->owner?->last_name)),
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
