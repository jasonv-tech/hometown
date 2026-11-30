<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToSpecialtySubtype;
use Illuminate\Database\Eloquent\Model;
use Override;

class SeoServiceTemplate extends Model
{
    use BelongsToSpecialtySubtype;

    protected $fillable = [
        'specialty_subtype_id', 'content_intro', 'content_what_to_expect',
        'content_common_problems', 'content_faq', 'content_pricing_context',
        'meta_title_template', 'meta_description_template', 'generated_at',
    ];

    public function renderTitle(string $city, string $state): string
    {
        return str_replace(
            ['{city}', '{state}'],
            [$city, $state],
            $this->meta_title_template
        );
    }

    public function renderDescription(string $city, string $state): string
    {
        return str_replace(
            ['{city}', '{state}'],
            [$city, $state],
            $this->meta_description_template
        );
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'content_faq' => 'array',
            'generated_at' => 'datetime',
        ];
    }
}
