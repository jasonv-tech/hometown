<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Models\User;
use App\Support\Timezone;
use App\Support\Typed;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Hometown in numbers, for the accelerator and anyone else who asks: signups since the old site, the pros, the work in
 * the app, what customers asked for and what the AI did with it. Every figure is a count of real rows. Left out:
 * Google's pre-launch robots, test accounts and the website's guest chats (nearly all of them search-engine robots
 * opening the chat from a page). The team's own accounts are not signups or pros, but the jobs done through them are.
 */
final class HometownNumbers
{
    /** Verified pros are counted from the month the new app opened to pros. */
    public const string NEW_PROS_FROM = '2026-08-01';

    /** The expiry the system writes when nobody took a request in time. */
    private const array EXPIRED = ['auto_cancelled_inactivity', 'auto_cancelled_conversation_inactive'];

    private CarbonImmutable $now;

    public function __construct(?CarbonImmutable $now = null)
    {
        $this->now = $now ?? CarbonImmutable::now(Timezone::BUSINESS);
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return [
            'as_of' => $this->now->format('F j, Y'),
            'signups' => $this->signups(),
            'pros' => $this->pros(),
            'work' => $this->work(),
            'requests' => $this->requests(),
            'ai' => $this->ai(),
        ];
    }

    /** The address the system gives the customers it makes for a pro (a texter, a client off the platform). */
    private const string MADE_BY_THE_SYSTEM = '%@hometown.local';

    /** People who signed up: everyone counted, not the back office, not the customers the system made. */
    private function people(): Builder
    {
        return DB::table('users')
            ->whereNull('deleted_at')
            ->whereNull('left_out_of_numbers')
            ->where('email', 'not like', self::MADE_BY_THE_SYSTEM)
            ->whereNotIn('id', User::query()->backOffice()->select('id'));
    }

    /** Accounts whose activity is real: the people, the team's own accounts, second accounts and the customers the system made. */
    private function workers(): Builder
    {
        return DB::table('users')
            ->whereNull('deleted_at')
            ->where(static fn (Builder $q): Builder => $q->whereNull('left_out_of_numbers')->orWhereNotIn('left_out_of_numbers', User::NOT_REAL_ACCOUNTS));
    }

    /** @return array<string, mixed> */
    private function signups(): array
    {
        $rows = $this->people()->get(['id', 'is_contractor', 'imported_from', 'created_at']);
        $years = [];
        foreach ($rows as $row) {
            $year = CarbonImmutable::parse(Typed::string($row->created_at), 'UTC')->setTimezone(Timezone::BUSINESS)->year;
            $years[$year] ??= ['year' => $year, 'pros' => 0, 'customers' => 0];
            $years[$year][(bool) $row->is_contractor ? 'pros' : 'customers']++;
        }

        ksort($years);
        $pros = $rows->filter(static fn (object $r): bool => (bool) $r->is_contractor)->count();
        $oldSite = $rows->filter(static fn (object $r): bool => $r->imported_from === User::IMPORTED_FROM_OLD_SITE)->count();
        $first = $rows->min('created_at');

        return [
            'total' => $rows->count(),
            'pros' => $pros,
            'customers' => $rows->count() - $pros,
            'old_site' => $oldSite,
            'new_site' => $rows->count() - $oldSite,
            'since' => $first === null ? null : CarbonImmutable::parse(Typed::string($first), 'UTC')->setTimezone(Timezone::BUSINESS)->format('F Y'),
            'by_year' => array_values($years),
            'states' => $this->states(),
        ];
    }

    /** The states people are in: a pro's business ZIP, an address someone saved, the ZIP they gave the old site. */
    private function states(): int
    {
        $ids = $this->people()->select('id');
        $zips = DB::table('companies')->whereIn('owner_id', $ids)->whereNotNull('zipcode')->where('zipcode', '!=', '')->pluck('zipcode')
            ->merge(DB::table('metas')->whereIn('metable_type', ['user', 'User', User::class])->whereIn('metable_id', $ids)->where('key', 'old_site_zip')->pluck('value'))
            ->map(static fn (mixed $zip): string => substr(preg_replace('/\D/', '', Typed::string($zip)) ?? '', 0, 5))
            ->filter(static fn (string $zip): bool => strlen($zip) === 5)
            ->unique()
            ->values();
        $fromZips = $zips->isEmpty() ? collect() : DB::table('us_locations')->whereIn('zipcode', $zips->all())->whereNotNull('state_abbr')->distinct()->pluck('state_abbr');
        $saved = DB::table('addresses')->whereIn('addressable_type', ['user', 'User', User::class])->whereIn('addressable_id', $ids)
            ->whereNotNull('state')->where('state', '!=', '')->distinct()->pluck('state');

        return $fromZips->merge($saved)->map(static fn (mixed $s): string => strtoupper(trim(Typed::string($s))))
            ->filter(static fn (string $s): bool => strlen($s) === 2)->unique()->count();
    }

    /** @return array<string, int> */
    private function pros(): array
    {
        $pros = fn (): Builder => $this->people()->where('is_contractor', true);
        $active = function (int $days) use ($pros): int {
            $since = $this->now->subDays($days)->utc();
            $ids = $pros()->select('id');

            return DB::table('device_tokens')->whereIn('user_id', $ids)->where('last_seen_at', '>=', $since)->pluck('user_id')
                ->merge(DB::table('personal_access_tokens')->whereIn('tokenable_type', ['user', 'User', User::class])->whereIn('tokenable_id', $ids)->where('last_used_at', '>=', $since)->pluck('tokenable_id'))
                ->unique()->count();
        };

        return [
            'total' => $pros()->count(),
            'verified' => $pros()->where('contractor_verification_status', User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED)->count(),
            'verified_since_august' => $pros()->where('contractor_verification_status', User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED)
                ->where('created_at', '>=', CarbonImmutable::parse(self::NEW_PROS_FROM, Timezone::BUSINESS)->utc())->count(),
            'active_30_days' => $active(30),
            'active_7_days' => $active(7),
        ];
    }

    /** @return array<string, int|float> */
    private function work(): array
    {
        $jobs = fn (): Builder => DB::table('app_jobs')->whereNull('deleted_at')->whereIn('user_id', $this->workers()->select('id'));
        // What a job is worth: the pro's own price, else the top of the estimate.
        $value = 'CASE WHEN labor_total > 0 THEN labor_total + COALESCE(materials_total, 0) ELSE COALESCE(price_max, price_min, 0) END';
        $sum = static fn (Builder $q): float => round(Typed::float($q->sum(DB::raw($value))), 2);
        $pastDue = fn (): Builder => $jobs()->whereIn('status', ['scheduled', 'in_progress'])->whereNotNull('scheduled_at')->where('scheduled_at', '<', $this->now->utc());

        return [
            'jobs' => $jobs()->where('status', '!=', 'cancelled')->count(),
            'completed' => $jobs()->where('status', 'completed')->count(),
            'completed_value' => $sum($jobs()->where('status', 'completed')),
            'priced_value' => $sum($jobs()->where('status', '!=', 'cancelled')),
            'past_due' => $pastDue()->count(),
            'past_due_value' => $sum($pastDue()),
            'pros_with_jobs' => $jobs()->where('status', '!=', 'cancelled')->distinct()->count('user_id'),
        ];
    }

    /** @return array<string, int> */
    private function requests(): array
    {
        $ids = $this->workers()->select('id');
        $requests = static fn (): Builder => DB::table('appointments')->whereNull('deleted_at')->whereIn('user_id', $ids);

        return [
            'requests' => $requests()->count(),
            'customers' => $requests()->distinct()->count('user_id'),
            'booked_by_ai' => $requests()->where('created_by_ai', true)->count(),
            'expired_without_a_pro' => $requests()->whereIn('cancellation_reason', self::EXPIRED)->count(),
        ];
    }

    /** @return array<string, int> */
    private function ai(): array
    {
        $ids = $this->workers()->select('id');
        $answered = static fn (Builder $threads): Builder => DB::table('chat_messages')->whereIn('thread_id', $threads->select('id'))->where('role', 'assistant');
        $texts = DB::table('chat_threads')->whereNull('deleted_at')->where('origin_type', 'sms');
        // Chats from people signed in, never the website's guests.
        $chats = DB::table('chat_threads')->whereNull('deleted_at')->where('is_ai_chat', true)->where('is_guest', false)
            ->whereIn('id', DB::table('chat_messages')->where('role', 'user')->whereIn('user_id', $ids)->select('thread_id'));

        return [
            'text_conversations' => $answered(clone $texts)->distinct()->count('thread_id'),
            'text_replies' => $answered(clone $texts)->count(),
            'app_chats' => $answered(clone $chats)->distinct()->count('thread_id'),
            'booked_by_ai' => DB::table('appointments')->whereNull('deleted_at')->whereIn('user_id', $ids)->where('created_by_ai', true)->count(),
        ];
    }
}
