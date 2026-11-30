<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * A prefixed public id (cus_, job_…) the Business API shows instead of the row's id, given to each new row. The
 * model declares PUBLIC_ID_PREFIX.
 */
trait HasPublicId
{
    public static function bootHasPublicId(): void
    {
        static::creating(static function (self $model): void {
            $current = $model->getAttribute('public_id');
            if (! is_string($current) || $current === '') {
                $model->setAttribute('public_id', static::PUBLIC_ID_PREFIX.Str::ulid());
            }
        });
    }

    /** The row's public id, given now when an older row had none. */
    public function publicId(): string
    {
        $current = $this->getAttribute('public_id');
        if (is_string($current) && $current !== '') {
            return $current;
        }

        $id = static::PUBLIC_ID_PREFIX.Str::ulid();
        static::query()->whereKey($this->getKey())->whereNull('public_id')->toBase()->update(['public_id' => $id]);
        $this->setAttribute('public_id', $id);

        return $id;
    }
}
