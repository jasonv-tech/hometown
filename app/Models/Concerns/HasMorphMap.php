<?php

declare(strict_types=1);

namespace App\Models\Concerns;

/**
 * Trait for models that use polymorphic relations. Ensures the model is properly registered in the Eloquent morph map
 * for polymorphic relation resolution (addresses, media, metas, etc.).
 */
trait HasMorphMap
{
    /**
     * Boot the trait.
     *
     * Assumes the morph map has been properly configured in AppServiceProvider.
     */
    public static function bootHasMorphMap(): void
    {
        // Morph map is configured in AppServiceProvider::boot()
    }
}
