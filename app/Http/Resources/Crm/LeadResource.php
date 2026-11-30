<?php

declare(strict_types=1);

namespace App\Http\Resources\Crm;

use App\Http\Resources\Resource;
use App\Models\Lead;
use App\Support\Typed;
use Illuminate\Http\Request;
use Override;

/** @mixin Lead */
class LeadResource extends Resource
{
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'customer_id' => $this->customer_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone_e164' => $this->phone_e164,
            'service_type' => $this->service_type,
            'description' => $this->description,
            'budget_hint' => $this->budget_hint,
            'zipcode' => $this->zipcode,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'status_color' => $this->status?->color(),
            'score' => $this->score,
            'source' => $this->source,
            'assigned_user_id' => $this->assigned_user_id,
            'assignee' => $this->whenLoaded('assignee', fn (): array => [
                'id' => $this->assignee?->id,
                'name' => Typed::filled(trim($this->assignee?->first_name.' '.$this->assignee?->last_name)),
            ]),
            'converted_to_deal_id' => $this->converted_to_deal_id,
            'received_at' => $this->received_at?->toISOString(),
            'first_response_at' => $this->first_response_at?->toISOString(),
            'converted_at' => $this->converted_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
