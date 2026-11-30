<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Catalog\ServiceEnablementRequest;
use App\Models\User;

/** A pro asks for a service Hometown does not price yet; the team reviews it with the trade's real hours. */
final readonly class RequestServiceAction
{
    /** @param list<string> $regions */
    public function execute(User $pro, string $name, string $specialtySlug, string $unit, array $regions): ServiceEnablementRequest
    {
        return ServiceEnablementRequest::query()->create([
            'requester_user_id' => $pro->id, 'company_id' => $pro->company?->id, 'proposed_name' => $name,
            'specialty_slug' => $specialtySlug, 'unit' => $unit, 'regions' => array_values(array_unique($regions)), 'status' => 'submitted',
        ]);
    }
}
