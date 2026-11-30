<?php

declare(strict_types=1);

namespace App\Console\Commands\Offer;

use App\Mail\OfferEndingMail;
use App\Models\EmailTemplate;
use App\Models\User;
use App\Support\EmailSuppression;
use App\Support\Offer;
use App\Support\Timezone;
use App\Support\Typed;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * The three emails to the pros before the launch giveaway ends (ADR-19): two weeks before, three days before and on the
 * day. Runs daily; each stage goes to each pro once, and a stage whose day was missed still goes out until the next one
 * starts. More in docs/internal/audit/SendOfferEndNotices.md.
 */
final class SendOfferEndNotices extends Command
{
    public const array STAGES = ['14d' => 'offer_end_14d', '3d' => 'offer_end_3d', '0d' => 'offer_end_0d'];

    public const array DAYS_BEFORE = ['14d' => 14, '3d' => 3, '0d' => 0];

    protected $signature = 'offer:send-end-notices
        {--stage= : 14d, 3d or 0d instead of the stage today calls for}
        {--to= : Send one sample of the stage to this address and record nothing}
        {--dry : List who would get it and send nothing}';

    protected $description = 'Email the pros before the launch giveaway ends (14 days, 3 days, the day)';

    public function handle(): int
    {
        $ends = Offer::freeUntil();
        if (! $ends instanceof CarbonImmutable) {
            $this->info('No giveaway is set (OFFER_FREE_UNTIL is empty): nothing to send.');

            return self::SUCCESS;
        }

        $stage = (Typed::filled($this->option('stage')) ?? self::stageFor($ends, CarbonImmutable::now(Timezone::BUSINESS)));
        if ($stage === null) {
            $this->info("Nothing to send today. The giveaway ends on {$ends->toDateString()}.");

            return self::SUCCESS;
        }

        $template = $this->templateFor($stage);
        if (is_int($template)) {
            return $template;
        }

        $to = Typed::filled($this->option('to'));
        if ($to !== null) {
            return $this->sendASample($to, $stage, $ends, $template);
        }

        if (in_array($stage, (array) config('offer.paused_stages', []), true)) {
            $this->info("The {$stage} notice is paused (OFFER_PAUSED_STAGES): nothing sent.");

            return self::SUCCESS;
        }

        $blocked = $this->blocked();
        if ($blocked !== null) {
            return $blocked;
        }

        [$sent, $skipped] = $this->sendTheStage($stage, $ends, $template);

        $verb = Typed::given($this->option('dry')) ? 'Would send' : 'Sent';
        $this->info("{$verb} {$stage} to {$sent} pros; {$skipped} skipped for bounced addresses.");

        return self::SUCCESS;
    }

    /** The stage a day falls in, or null outside the three windows. */
    public static function stageFor(CarbonImmutable $ends, CarbonImmutable $today): ?string
    {
        $day = $today->startOfDay();
        // The calendar date the config names, in the pros' time zone. Converting
        // midnight UTC to Chicago would make December 1 start on November 30.
        $end = CarbonImmutable::parse($ends->toDateString(), $today->getTimezone())->startOfDay();

        return match (true) {
            $day->lt($end->subDays(14)) => null,
            $day->lt($end->subDays(3)) => '14d',
            $day->lt($end) => '3d',
            $day->lt($end->addDays(3)) => '0d',
            default => null,
        };
    }

    /**
     * Active pros with an address who will lose access when the giveaway ends:
     * not paying, and not kept free by an admin past the end. Robots, test and
     * team accounts are left out, and so is a pro imported from the old site
     * who has not come back yet.
     *
     * @return Builder<User>
     */
    public static function recipients(CarbonImmutable $ends): Builder
    {
        return User::query()
            ->where('is_contractor', true)
            ->where('is_active', true)
            // A pro who joins after the end never had the free access: "your
            // free access has ended" would be news about something they did
            // not have.
            ->where('created_at', '<', $ends)
            ->whereNotNull('email')
            ->where('email', '!=', '')
            // Google's pre-launch robots, test accounts and the team's own are not pros to write to.
            ->whereNull('left_out_of_numbers')
            // A pro brought over from the old site has not used the free period until they sign in; the launch
            // letter is their first word from Hometown, not "your free access ended".
            ->where(static fn (Builder $q): Builder => $q->whereNull('imported_from')
                ->orWhereNotNull('email_verified_at')
                ->orWhereHas('tokens'))
            ->where(fn (QueryBuilder $q): QueryBuilder => $q->whereNull('app_tier1_active')->orWhere('app_tier1_active', false))
            ->where(fn (QueryBuilder $q): QueryBuilder => $q->whereNull('app_tier2_active')->orWhere('app_tier2_active', false))
            ->where(fn (QueryBuilder $q): QueryBuilder => $q->whereNull('app_tier1_free_until')->orWhere('app_tier1_free_until', '<=', $ends))
            ->where(fn (QueryBuilder $q): QueryBuilder => $q->whereNull('app_tier2_free_until')->orWhere('app_tier2_free_until', '<=', $ends));
    }

    /** The stage's template, or the exit code when the stage is not one or its template is missing. */
    private function templateFor(string $stage): EmailTemplate|int
    {
        if (! isset(self::STAGES[$stage])) {
            $this->error('The stage is 14d, 3d or 0d.');

            return self::INVALID;
        }

        $template = EmailTemplate::query()->whereNull('company_id')->where('key', self::STAGES[$stage])->first();
        if ($template === null) {
            $this->error('The template '.self::STAGES[$stage].' is missing; run the migrations.');

            return self::FAILURE;
        }

        return $template;
    }

    /**
     * One sample to an address, sent now and recorded nowhere: an unsaved user reads "Hi there", since a queued mail
     * cannot carry a user that is not in the database. The subject names the day the real one goes out.
     */
    private function sendASample(string $to, string $stage, CarbonImmutable $ends, EmailTemplate $template): int
    {
        $goesOut = CarbonImmutable::parse($ends->toDateString())->subDays(self::DAYS_BEFORE[$stage] ?? 0)->format('F j');
        Mail::to($to)->sendNow(new OfferEndingMail(new User(['email' => $to]), $template, $goesOut));
        $this->info("Sent a sample of {$stage} to {$to} (it goes out to the pros on {$goesOut}).");

        return self::SUCCESS;
    }

    /**
     * The exit code when nothing may go out: the notices are off, or the price after the giveaway is not set, so the
     * emails would say "TBD". A dry run still lists who would get it.
     */
    private function blocked(): ?int
    {
        if (Typed::given($this->option('dry'))) {
            return null;
        }

        if (! Typed::given(config('offer.end_notices'))) {
            $this->info('OFFER_END_NOTICES is off: nothing sent.');

            return self::SUCCESS;
        }

        if (! Offer::priceKnown()) {
            $this->error('OFFER_PRICE_AFTER is not a price yet, so the emails would say "TBD". Nothing sent.');

            return self::FAILURE;
        }

        return null;
    }

    /**
     * The stage to every pro who has not had it for this end date, a bounced address skipped.
     *
     * @return array{int, int} sent and skipped
     */
    private function sendTheStage(string $stage, CarbonImmutable $ends, EmailTemplate $template): array
    {
        $sent = 0;
        $skipped = 0;
        self::recipients($ends)->whereNotExists(static fn (QueryBuilder $q): QueryBuilder => $q->from('offer_notices')
            ->whereColumn('offer_notices.user_id', 'users.id')
            ->where('stage', $stage)
            ->where('offer_ends_on', $ends->toDateString()))
            ->orderBy('id')
            ->chunkById(200, function (Collection $users) use ($stage, $ends, $template, &$sent, &$skipped): void {
                foreach ($users as $user) {
                    $outcome = $this->noticeOne($user, $stage, $ends, $template);
                    $sent += $outcome === 'sent' ? 1 : 0;
                    $skipped += $outcome === 'skipped' ? 1 : 0;
                }
            });

        return [$sent, $skipped];
    }

    /**
     * One pro: a bounced address skipped, listed on a dry run, or recorded first and then emailed, so a pro who got it
     * never gets it twice because the next run could not tell.
     *
     * @return 'sent'|'skipped'|null
     */
    private function noticeOne(User $user, string $stage, CarbonImmutable $ends, EmailTemplate $template): ?string
    {
        if (EmailSuppression::has($user->email)) {
            return 'skipped';
        }

        if (Typed::given($this->option('dry'))) {
            $this->line("  {$user->id}  {$user->email}");

            return 'sent';
        }

        $recorded = DB::table('offer_notices')->insertOrIgnore([
            'user_id' => $user->id,
            'stage' => $stage,
            'offer_ends_on' => $ends->toDateString(),
            'sent_at' => now(),
        ]);
        if ($recorded !== 1) {
            return null;
        }

        Mail::to($user->email)->queue(new OfferEndingMail($user, $template));

        return 'sent';
    }
}
