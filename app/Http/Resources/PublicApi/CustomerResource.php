<?php

declare(strict_types=1);

namespace App\Http\Resources\PublicApi;

use App\Models\Platform\ApiTenantCustomer;

/** An end customer as the API returns it to the tenant that keeps it, phone and email included. */
final class CustomerResource
{
    /** @return array<string, mixed> */
    public static function of(ApiTenantCustomer $customer): array
    {
        $estimates = $customer->getAttribute('estimates_count');

        return [
            'id' => $customer->public_id,
            'object' => 'customer',
            'environment' => $customer->environment,
            'external_id' => $customer->external_id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'email' => $customer->email,
            'address' => $customer->address,
            'region' => $customer->region_code,
            'notes' => $customer->notes,
            'metadata' => $customer->metadata ?? (object) [],
            'estimates_count' => is_numeric($estimates) ? (int) $estimates : $customer->estimates()->count(),
            'created_at' => $customer->created_at?->toIso8601String(),
            'updated_at' => $customer->updated_at?->toIso8601String(),
        ];
    }
}
