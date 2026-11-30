<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Support\Typed;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Override;

/** A row as the API and the pages send it, by field; each resource names its own fields. */
abstract class Resource extends JsonResource
{
    /** @return array<string, mixed> */
    #[Override]
    public function toArray(Request $request): array
    {
        return Typed::keyed(parent::toArray($request));
    }
}
