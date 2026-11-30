<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

class CustomField extends AbstractModel
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'entity_type', 'name', 'slug', 'field_type',
        'options', 'required', 'sort_order',
    ];

    /** @return HasMany<CustomFieldValue, $this> */
    public function values(): HasMany
    {
        return $this->hasMany(CustomFieldValue::class);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'required' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
