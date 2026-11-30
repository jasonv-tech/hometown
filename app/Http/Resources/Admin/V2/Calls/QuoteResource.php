<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin\V2\Calls;

use App\Http\Resources\Resource;
use Illuminate\Http\Request;
use Override;

/** A price preview for a call: the pros in the zone, their open times and the range the engine gives. */
class QuoteResource extends Resource
{
    #[Override]
    public function toArray(Request $request): array
    {
        $data = (array) $this->resource;

        return [
            'contractors_in_zone' => $data['contractors_in_zone'] ?? 0,
            'suggestions' => $data['suggestions'] ?? [],
            'slots' => $data['slots'] ?? [],
            'price_range' => $data['price_range'] ?? ['low' => null, 'high' => null],
            'fallback' => $data['fallback'] ?? null,
            'scope' => $data['scope'] ?? null,
        ];
    }
}
