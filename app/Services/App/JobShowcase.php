<?php

declare(strict_types=1);

namespace App\Services\App;

use App\Models\AppJob;
use App\Models\JobPhoto;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Deciding what finished work is fit to show, and freezing it when it is. The rule is deliberately strict. More in
 * docs/internal/audit/JobShowcase.md.
 */
class JobShowcase
{
    /** Below this the site does not send anyone to the wall: an empty shop window says less than none. */
    private const int MINIMUM_TO_LINK = 3;

    /** Enough to tell Canada from California when both end in "CA". */
    private const array CANADA = [
        'ontario', 'quebec', 'british columbia', 'alberta', 'manitoba',
        'saskatchewan', 'nova scotia', 'new brunswick', 'newfoundland',
        'prince edward island',
    ];

    /**
     * Spelled-out names, lowercased. A contractor types "Mississippi" as often as "MS", and the job parser copies
     * whatever the customer wrote. Telling them to "add the address" when it is already there only pushes them to
     * retype it looser.
     */
    private const array STATE_NAMES = [
        'alabama' => 'AL', 'alaska' => 'AK', 'arizona' => 'AZ', 'arkansas' => 'AR',
        'california' => 'CA', 'colorado' => 'CO', 'connecticut' => 'CT',
        'delaware' => 'DE', 'florida' => 'FL', 'georgia' => 'GA', 'hawaii' => 'HI',
        'idaho' => 'ID', 'illinois' => 'IL', 'indiana' => 'IN', 'iowa' => 'IA',
        'kansas' => 'KS', 'kentucky' => 'KY', 'louisiana' => 'LA', 'maine' => 'ME',
        'maryland' => 'MD', 'massachusetts' => 'MA', 'michigan' => 'MI',
        'minnesota' => 'MN', 'mississippi' => 'MS', 'missouri' => 'MO',
        'montana' => 'MT', 'nebraska' => 'NE', 'nevada' => 'NV',
        'new hampshire' => 'NH', 'new jersey' => 'NJ', 'new mexico' => 'NM',
        'new york' => 'NY', 'north carolina' => 'NC', 'north dakota' => 'ND',
        'ohio' => 'OH', 'oklahoma' => 'OK', 'oregon' => 'OR',
        'pennsylvania' => 'PA', 'rhode island' => 'RI', 'south carolina' => 'SC',
        'south dakota' => 'SD', 'tennessee' => 'TN', 'texas' => 'TX',
        'utah' => 'UT', 'vermont' => 'VT', 'virginia' => 'VA',
        'washington' => 'WA', 'west virginia' => 'WV', 'wisconsin' => 'WI',
        'wyoming' => 'WY', 'district of columbia' => 'DC',
    ];

    private const array STATES = [
        'AL', 'AK', 'AZ', 'AR', 'CA', 'CO', 'CT', 'DE', 'FL', 'GA',
        'HI', 'ID', 'IL', 'IN', 'IA', 'KS', 'KY', 'LA', 'ME', 'MD',
        'MA', 'MI', 'MN', 'MS', 'MO', 'MT', 'NE', 'NV', 'NH', 'NJ',
        'NM', 'NY', 'NC', 'ND', 'OH', 'OK', 'OR', 'PA', 'RI', 'SC',
        'SD', 'TN', 'TX', 'UT', 'VT', 'VA', 'WA', 'WV', 'WI', 'WY',
        'DC',
    ];

    /** Why a job cannot be shown yet, or null when it can. */
    public function blockedBecause(AppJob $job): ?string
    {
        if ($job->status !== 'completed') {
            return 'Finish the job first.';
        }

        if ($this->finalPrice($job) === null) {
            return 'Add what you charged for it.';
        }

        $kinds = $this->photoKinds($job);

        if (! in_array('before', $kinds, true)) {
            return 'Add a before photo.';
        }

        if (! in_array('after', $kinds, true)) {
            return 'Add an after photo.';
        }

        if ($this->state($job) === null) {
            return 'Add the address so we can show which state it was in.';
        }

        return null;
    }

    public function canShow(AppJob $job): bool
    {
        return $this->blockedBecause($job) === null;
    }

    /**
     * What the job actually came to. The real totals win over the estimate, because the price shown is the one that got
     * paid. A range collapses to its top, the number a customer would have been quoted.
     */
    public function finalPrice(AppJob $job): ?float
    {
        $actual = (float) ($job->labor_total ?? 0) + (float) ($job->materials_total ?? 0);
        if ($actual > 0) {
            return round($actual, 2);
        }

        foreach ([$job->price_max, $job->price_min] as $fallback) {
            if ($fallback !== null && (float) $fallback > 0) {
                return round((float) $fallback, 2);
            }
        }

        return null;
    }

    /**
     * The two-letter state, read out of the address. Resolved here and stored, so nothing downstream ever needs the
     * address again. Matches a state code sitting before a ZIP ("Ocean Springs, MS 39564") or at the end of the line,
     * and refuses anything it is not sure about rather than guessing at a neighbour's state.
     */
    public function state(AppJob $job): ?string
    {
        $address = trim((string) $job->address);
        if ($address === '') {
            return null;
        }

        $codes = implode('|', self::STATES);
        $names = implode('|', array_keys(self::STATE_NAMES));

        // Read from the END, which is where a US address puts its state. More in docs/internal/audit/JobShowcase.md.
        $tail = preg_replace('/,?\s*(USA|U\.S\.A\.|United States|US)\s*\.?$/i', '', $address);
        $tail = trim((string) $tail, " \t\n\r\0\x0B,.");

        // "…, Toronto, Ontario, CA" is Canada, not California, the two share a code. A province immediately before it
        // settles which, and anything still ambiguous gets no state rather than a wrong one.
        if (preg_match('/\b('.implode('|', self::CANADA).')\b/i', $tail) === 1) {
            return null;
        }

        // "…, Ocean Springs, MS 39564", the code immediately before the ZIP that ends the address.
        if (preg_match('/\b('.$codes.')\s+\d{5}(?:-\d{4})?$/i', $tail, $m) === 1) {
            return strtoupper($m[1]);
        }

        // "…, Ocean Springs, MS", the code IS the end.
        if (preg_match('/[,\s]('.$codes.')$/i', $tail, $m) === 1) {
            return strtoupper($m[1]);
        }

        // Spelled out, which is what a person types and what the job parser
        // pulls out of a pasted message: "…, Biloxi, Mississippi 39531".
        if (preg_match('/\b('.$names.')\b(?:\s+\d{5}(?:-\d{4})?)?$/i', $tail, $m) === 1) {
            return self::STATE_NAMES[strtolower($m[1])] ?? null;
        }

        return null;
    }

    /** Freeze the job into the showcase. Assumes canShow() already passed. */
    public function publish(AppJob $job): AppJob
    {
        $this->publishPhotos($job);

        $job->forceFill([
            'showcased_at' => now(),
            'showcase_state' => $this->state($job),
            'showcase_price' => $this->finalPrice($job),
        ])->save();

        return $job;
    }

    public function withdraw(AppJob $job): AppJob
    {
        $this->unpublishPhotos($job);

        $job->forceFill([
            'showcased_at' => null,
            'showcase_state' => null,
            'showcase_price' => null,
        ])->save();

        return $job;
    }

    /** The jobs the public wall may show. */
    /** The public wall has enough work on it to link to; counted every ten minutes. */
    public function wallHasWork(): bool
    {
        try {
            return Typed::flag(Cache::remember('showcase:wall_has_work', 600, fn (): bool => $this->published()->count() >= self::MINIMUM_TO_LINK));
        } catch (Throwable $throwable) {
            Log::warning('[showcase] could not count the wall: '.$throwable->getMessage());

            return false;
        }
    }

    /** @return Builder<AppJob> */
    public function published(): Builder
    {
        return AppJob::query()
            ->whereNotNull('showcased_at')
            // Publishing is a snapshot, not a promise. The wall asks for what it needs every time: finished work with a
            // public copy of both its before and after photos. Deleting a photo or reopening the work takes it down.
            ->where('status', 'completed')
            ->whereHas('photos', fn (QueryBuilder $q): QueryBuilder => $q->where('kind', 'before')->whereNotNull('showcase_path'))
            ->whereHas('photos', fn (QueryBuilder $q): QueryBuilder => $q->where('kind', 'after')->whereNotNull('showcase_path'))
            // The account behind the work must still be showable: not deleted, deactivated or suspended. A deleted pro
            // has no takedown button left, so the wall drops them by itself.
            ->whereHas('user', fn (QueryBuilder $q): QueryBuilder => $q
                ->whereNull('deleted_at')
                ->where('is_active', true)
                ->where(fn (QueryBuilder $w): QueryBuilder => $w
                    ->whereNull('contractor_account_status')
                    ->orWhere('contractor_account_status', '!=', 'suspended')));
    }

    /**
     * The public shape. Note what is absent: no address, no customer, no
     * client_id, no notes. A stranger sees the work and the price, nothing
     * that belongs to the person who paid for it.
     *
     * @return array<string, mixed>
     */
    public function publicPayload(AppJob $job): array
    {
        $photos = $job->relationLoaded('photos') ? $job->photos : $job->photos()->get();

        // showcase_path only, never path. The original is the file the
        // contractor's own app renders from, and handing it to the open
        // internet is what made withdrawing impossible to honour.
        $pick = static fn (string $kind): array => $photos
            ->filter(static fn (JobPhoto $p): bool => $p->kind?->value === $kind && Typed::filled($p->showcase_path) !== null)
            ->sortBy('id')
            ->map(static fn (JobPhoto $p): array => [
                'url' => Storage::disk($p->disk)->url(Typed::string($p->showcase_path)),
                'thumb_url' => Storage::disk($p->disk)->url(Typed::string($p->showcase_path)),
            ])
            ->values()
            ->all();

        return [
            'id' => $job->id,
            'service' => $job->service_title,
            'description' => $job->service_description,
            'price' => $job->showcase_price !== null ? (float) $job->showcase_price : null,
            'state' => $job->showcase_state,
            'completed_at' => $job->completed_at?->toDateString(),
            'before' => $pick('before'),
            'after' => $pick('after'),
        ];
    }

    /**
     * Write a second copy of each shown photo, for the public to load. The contractor's photo is stored once, on the
     * public disk, and their own app renders from that file. More in docs/internal/audit/JobShowcase.md.
     */
    private function publishPhotos(AppJob $job): void
    {
        foreach ($this->shownPhotos($job) as $photo) {
            $copy = Typed::filled($photo->showcase_path);
            if ($copy !== null && Storage::disk($photo->disk)->exists($copy)) {
                continue;
            }

            $extension = Typed::filled(pathinfo($photo->path, PATHINFO_EXTENSION)) ?? 'jpg';
            $target = 'showcase/'.Str::uuid()->toString().'.'.$extension;

            if (! Storage::disk($photo->disk)->exists($photo->path)) {
                // The original is gone. Nothing to show, and refusing to
                // publish the rest of the job over it would be worse.
                Log::warning('[JobShowcase] original photo missing, not published', [
                    'photo' => $photo->id, 'path' => $photo->path,
                ]);

                continue;
            }

            if (Storage::disk($photo->disk)->copy($photo->path, $target)) {
                $photo->forceFill(['showcase_path' => $target])->save();
            }
        }
    }

    /** Delete the public copies and forget them. The originals stay put. */
    private function unpublishPhotos(AppJob $job): void
    {
        $photos = $job->relationLoaded('photos') ? $job->photos : $job->photos()->get();

        foreach ($photos as $photo) {
            $copy = Typed::filled($photo->showcase_path);
            if ($copy === null) {
                continue;
            }

            try {
                Storage::disk($photo->disk)->delete($copy);
            } catch (Throwable $e) {
                // A file that will not delete must not keep the job on the wall. The contractor pressed a button that
                // says the work is private now; leaving it published because a disk misbehaved is the one outcome they
                // cannot recover from themselves.
                Log::warning('[JobShowcase] could not delete public copy', [
                    'photo' => $photo->id, 'path' => $photo->showcase_path,
                    'error' => $e->getMessage(),
                ]);
            }

            $photo->forceFill(['showcase_path' => null])->save();
        }
    }

    /** @return Collection<int, JobPhoto> */
    private function shownPhotos(AppJob $job): Collection
    {
        $photos = $job->relationLoaded('photos') ? $job->photos : $job->photos()->get();

        return $photos->filter(
            fn (JobPhoto $p): bool => in_array($p->kind?->value, ['before', 'after'], true)
        )->values();
    }

    /** @return list<string> */
    private function photoKinds(AppJob $job): array
    {
        $photos = $job->relationLoaded('photos') ? $job->photos : $job->photos()->get();

        return array_values(array_unique(array_filter($photos->map(static fn (JobPhoto $p): string => $p->kind->value)->all(), is_string(...))));
    }
}
