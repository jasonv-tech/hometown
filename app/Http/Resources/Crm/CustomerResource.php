<?php

declare(strict_types=1);

namespace App\Http\Resources\Crm;

use App\Http\Resources\Resource;
use App\Models\Customer;
use Illuminate\Http\Request;
use Override;

/** @mixin Customer */
class CustomerResource extends Resource
{
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'user_id' => $this->user_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone_e164' => $this->phone_e164,
            'lifecycle_stage' => $this->lifecycle_stage?->value,
            'lifecycle_stage_label' => $this->lifecycle_stage?->label(),
            'lifecycle_stage_color' => $this->lifecycle_stage?->color(),
            'source' => $this->source,
            'health_score' => $this->health_score,
            'churn_risk' => $this->churn_risk,
            'lifetime_value_cents' => $this->lifetime_value_cents,
            'tags_text' => $this->tags_text,
            'sms_opt_in' => $this->sms_opt_in,
            'email_opt_in' => $this->email_opt_in,
            'first_hired_at' => $this->first_hired_at?->toISOString(),
            'last_contact_at' => $this->last_contact_at?->toISOString(),
            'last_job_at' => $this->last_job_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'deals_count' => $this->whenCounted('deals'),
            'appointments_count' => $this->whenCounted('appointments'),
        ];
    }
}
