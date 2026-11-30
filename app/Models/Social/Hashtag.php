<?php

declare(strict_types=1);

namespace App\Models\Social;

use App\Models\AbstractModel;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use Override;

class Hashtag extends AbstractModel
{
    protected $table = 'hashtags';

    /** @return BelongsToMany<FeedPost, $this> */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(FeedPost::class, 'hashtag_post', 'hashtag_id', 'post_id');
    }

    /**
     * Extract #tags from text, upsert hashtag rows, return ID list.
     *
     * @return list<int>
     */
    public static function syncFromText(?string $text): array
    {
        if ((($text ?? '') === '')) {
            return [];
        }

        preg_match_all('/#([a-zA-Z0-9_]{2,40})/u', ($text ?? ''), $matches);
        $tags = collect($matches[1] ?? [])
            ->map(fn (string $t): string => strtolower($t))
            ->unique()
            ->values();

        $ids = [];
        foreach ($tags as $name) {
            $slug = Str::slug($name);
            if ($slug === '') {
                continue;
            }

            $tag = self::firstOrCreate(['slug' => $slug], ['name' => $name]);
            $tag->forceFill([
                'last_used_at' => Date::now(),
            ])->save();
            $ids[] = $tag->id;
        }

        return $ids;
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
        ];
    }
}
