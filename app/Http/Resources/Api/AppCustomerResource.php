<?php

declare(strict_types=1);

namespace App\Http\Resources\Api;

use App\Http\Resources\Resource;
use App\Models\AppCustomer;
use Illuminate\Http\Request;
use Override;

/**
 * @mixin AppCustomer
 */
final class AppCustomerResource extends Resource
{
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_id' => $this->client_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'lat' => $this->lat,
            'lng' => $this->lng,
            'notes' => $this->notes,
            'sms_opt_out' => $this->sms_opt_out,
            'updated_at_ms' => $this->updated_at_ms,
            'deleted' => $this->trashed(),
        ];
    }
}
