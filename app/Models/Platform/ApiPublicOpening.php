<?php

declare(strict_types=1);

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * When the Estimate API opened to anyone, and who opened it; a closed row is a reverted opening.
 *
 * @property Carbon $opened_at
 * @property string $opened_by
 * @property Carbon|null $closed_at
 * @property string|null $closed_by
 */
class ApiPublicOpening extends Model
{
    protected $fillable = ['opened_at', 'opened_by', 'closed_at', 'closed_by'];

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'closed_at' => 'datetime'];
    }
}
