<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\TextLine;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Override;

/**
 * A number that texted STOP to a pro's line. Only the texts webhook writes it:
 * STOP adds it, START takes it off. Nothing is texted to that number from that
 * line while it is here.
 */
class SmsOptOut extends Model
{
    protected $fillable = ['phone_e164', 'line_e164', 'opted_out_at'];

    /** The number texted STOP to this line and has not texted START since; customers.sms_opt_in is never read. */
    public static function covers(string $phoneE164, string $lineE164): bool
    {
        return $phoneE164 !== '' && $lineE164 !== '' && self::query()->where('phone_e164', $phoneE164)->where('line_e164', $lineE164)->exists();
    }

    /** STOP or START from the texts webhook, the only writer: STOP adds the number for that line, START takes it off. */
    public static function record(string $phone, string $line, bool $optedOut): void
    {
        [$phone, $line] = [TextLine::e164($phone), TextLine::e164($line)];
        if ($optedOut) {
            self::query()->updateOrCreate(['phone_e164' => $phone, 'line_e164' => $line], ['opted_out_at' => now()]);

            return;
        }

        self::query()->where('phone_e164', $phone)->where('line_e164', $line)->delete();
    }

    /**
     * "phone|line" for every pair among these conversations that texted STOP, in one query.
     *
     * @param  iterable<array-key, mixed>  $threads  chat threads with their metas loaded
     * @return Collection<string, int>
     */
    public static function amongThreads(iterable $threads): Collection
    {
        $pairs = collect($threads)->filter(static fn (mixed $thread): bool => $thread instanceof ChatThread)
            ->map(static fn (ChatThread $thread): array => $thread->textPair())
            ->filter(static fn (array $pair): bool => $pair[0] !== '' && $pair[1] !== '');
        $optOuts = $pairs->isEmpty() ? collect() : self::query()->whereIn('phone_e164', $pairs->pluck(0)->unique())->whereIn('line_e164', $pairs->pluck(1)->unique())->get(['phone_e164', 'line_e164']);

        return $optOuts->mapWithKeys(static fn (mixed $out): array => $out instanceof self ? [$out->phone_e164.'|'.$out->line_e164 => 1] : []);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'opted_out_at' => 'datetime',
        ];
    }
}
