<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasAddresses;
use App\Models\Concerns\HasMedia;
use App\Models\Concerns\HasTags;
use App\Models\Concerns\InteractsWithMeta;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class Listing extends AbstractModel
{
    use BelongsToCompany;
    use HasAddresses;
    use HasMedia;
    use HasTags;
    use InteractsWithMeta;
    use SoftDeletes;

    protected $fillable = [
        'company_id', 'title', 'description', 'price', 'rating',
        'upvotes', 'downvotes', 'is_sponsored', 'sponsorship_order',
        'language', 'tags',
    ];

    /** @return MorphMany<Review, $this> */
    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }

    /** @return HasMany<ListingPackage, $this> */
    public function packages(): HasMany
    {
        return $this->hasMany(ListingPackage::class, 'listing_id')->orderBy('order');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'rating' => 'float',
            'is_sponsored' => 'boolean',
            'tags' => 'array',
        ];
    }
}
