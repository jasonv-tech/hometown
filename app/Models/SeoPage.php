<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToSpecialtySubtype;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class SeoPage extends Model
{
    use BelongsToSpecialtySubtype;

    protected $fillable = [
        'specialty_subtype_id', 'us_location_id', 'slug',
        'title', 'meta_description', 'canonical_url',
        'content_body', 'json_ld', 'status', 'views_count', 'generated_at',
    ];

    /** @return BelongsTo<UsLocation, $this> */
    public function usLocation(): BelongsTo
    {
        return $this->belongsTo(UsLocation::class);
    }

    public function incrementViews(): void
    {
        $this->increment('views_count');
    }

    /** @param Builder<static> $query */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', 'published');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'json_ld' => 'array',
            'views_count' => 'integer',
            'generated_at' => 'datetime',
        ];
    }
}
