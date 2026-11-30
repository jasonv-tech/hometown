<?php

declare(strict_types=1);

namespace App\Http\Resources\Crm;

use App\Http\Resources\Resource;
use App\Models\QuoteItem;
use Illuminate\Http\Request;
use Override;

/** @mixin QuoteItem */
class QuoteItemResource extends Resource
{
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sort_order' => $this->sort_order,
            'description' => $this->description,
            'quantity' => $this->quantity,
            'unit_price_cents' => $this->unit_price_cents,
            'line_total_cents' => $this->line_total_cents,
            'taxable' => $this->taxable,
            'listing_id' => $this->listing_id,
            'listing_package_id' => $this->listing_package_id,
        ];
    }
}
