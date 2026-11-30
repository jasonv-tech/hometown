<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToListing;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Override;

/** One way a listing is sold: a title, a price or a range, and how long it takes. */
class ListingPackage extends Model
{
    use BelongsToListing;

    protected $fillable = [
        'listing_id', 'title', 'slogan', 'slogan_secondary', 'description',
        'price', 'price_min', 'price_max', 'price_range', 'time_estimate_hours', 'order',
    ];

    /**
     * The package as the chat offers it with a pro: its price and range, and the hours it takes.
     *
     * @return array<string, mixed>
     */
    public function asChatOption(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'price' => (float) $this->price,
            'price_min' => (float) ($this->price_min ?? $this->price),
            'price_max' => (float) ($this->price_max ?? $this->price),
            'price_range' => $this->price_range ?? $this->display_price,
            'time_estimate_hours' => $this->time_estimate_hours,
        ];
    }

    /**
     * The price as a customer reads it: the range written, else "$min-$max", else the single price.
     *
     * @return Attribute<non-empty-string, never>
     */
    protected function displayPrice(): Attribute
    {
        return Attribute::get(function (): string {
            $written = $this->price_range;
            $min = is_numeric($this->price_min) ? (float) $this->price_min : null;
            $max = is_numeric($this->price_max) ? (float) $this->price_max : null;

            return match (true) {
                is_string($written) && $written !== '' => $written,
                $min !== null && $max !== null && $min !== $max => '$'.number_format($min, 0).'-$'.number_format($max, 0),
                default => '$'.number_format(is_numeric($this->price) ? (float) $this->price : 0.0, 0),
            };
        });
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'price_min' => 'decimal:2',
            'price_max' => 'decimal:2',
            'time_estimate_hours' => 'integer',
            'order' => 'integer',
        ];
    }
}
