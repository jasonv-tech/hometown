<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Meta;

/** Key and value metadata kept in the polymorphic metas table, read and written by key. */
trait InteractsWithMeta
{
    use HasMetas;

    public function getMeta(string $key, mixed $default = null): mixed
    {
        $meta = $this->metas()->where('key', $key)->first();

        return $meta === null ? $default : $meta->value;
    }

    /** The value as text, or '' when there is none; from the loaded metas when they are loaded. */
    public function metaText(string $key): string
    {
        $value = $this->relationLoaded('metas') ? $this->loadedMeta($key) : $this->getMeta($key);

        return is_scalar($value) ? (string) $value : '';
    }

    /** The value as an id, or 0 when there is none. */
    public function metaId(string $key): int
    {
        $value = $this->metaText($key);

        return ctype_digit($value) ? (int) $value : 0;
    }

    public function setMeta(string $key, mixed $value): void
    {
        $this->metas()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public function deleteMeta(string $key): void
    {
        $this->metas()->where('key', $key)->delete();
    }

    private function loadedMeta(string $key): mixed
    {
        $metas = $this->getRelation('metas');
        foreach (is_iterable($metas) ? $metas : [] as $meta) {
            if ($meta instanceof Meta && $meta->key === $key) {
                return $meta->value;
            }
        }

        return null;
    }
}
