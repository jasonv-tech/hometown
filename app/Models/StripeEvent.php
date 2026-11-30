<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A Stripe webhook event, keyed by the webhook that received it (connect, billing or thin) and the id
 * Stripe gave it. Rows are read and written through of(), never by id alone.
 *
 * @property string $id
 * @property string $type
 * @property string $source
 * @property Carbon $received_at
 * @property Carbon|null $processed_at
 * @property string|null $error
 * @property int $attempts
 */
class StripeEvent extends AbstractModel
{
    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $fillable = ['id', 'type', 'source', 'received_at', 'processed_at', 'error'];

    /** @return Builder<self> the one event a webhook received under that id */
    public static function of(string $source, string $id): Builder
    {
        return self::query()->where('source', $source)->where('id', $id);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }
}
