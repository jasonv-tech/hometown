<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin\V2\Calls;

use App\Http\Resources\Resource;
use Illuminate\Http\Request;
use Override;

/** A caller looked up by phone for the team's call panel: the customer, their history and their addresses. */
class CustomerLookupResource extends Resource
{
    #[Override]
    public function toArray(Request $request): array
    {
        $data = (array) $this->resource;

        return [
            'customer' => $data['customer'] ?? null,
            'history' => $data['history'] ?? null,
            'addresses' => $data['addresses'] ?? [],
        ];
    }
}
