<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToListing;
use App\Models\Concerns\BelongsToQuote;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/** One line of a quote: what is done, how many, at what unit price; the line total is worked out on every save. */
class QuoteItem extends AbstractModel
{
    use BelongsToListing;
    use BelongsToQuote;

    protected $fillable = [
        'quote_id', 'sort_order', 'listing_id', 'listing_package_id',
        'description', 'quantity', 'unit_price_cents', 'line_total_cents', 'taxable',
    ];

    /** @return BelongsTo<ListingPackage, $this> */
    public function package(): BelongsTo
    {
        return $this->belongsTo(ListingPackage::class, 'listing_package_id');
    }

    #[Override]
    protected static function booted(): void
    {
        static::saving(static function (QuoteItem $item): void {
            $quantity = is_numeric($item->quantity) ? (float) $item->quantity : 0.0;
            $item->line_total_cents = (int) round($quantity * $item->unit_price_cents);
        });
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'quantity' => 'decimal:2',
            'unit_price_cents' => 'integer',
            'line_total_cents' => 'integer',
            'taxable' => 'boolean',
        ];
    }
}
