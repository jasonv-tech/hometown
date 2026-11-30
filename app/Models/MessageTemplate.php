<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasCampaigns;
use App\Support\Typed;
use Override;

/** A company's reusable message for campaigns, with {{name}} placeholders filled in when it is sent. */
abstract class MessageTemplate extends AbstractModel
{
    use BelongsToCompany;
    use HasCampaigns;

    protected $guarded = [];

    /** @param  array<string, mixed>  $vars */
    public function render(array $vars): string
    {
        $body = $this->bodyText();
        foreach ($vars as $key => $value) {
            $body = str_replace('{{'.$key.'}}', Typed::string($value), $body);
        }

        return $body;
    }

    /** The text the placeholders are filled in. */
    abstract protected function bodyText(): string;

    #[Override]
    protected function casts(): array
    {
        return [
            'merge_vars' => 'array',
            'is_system' => 'boolean',
        ];
    }
}
