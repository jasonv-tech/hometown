<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Console\Commands\Offer\SendOfferEndNotices;
use App\Http\Controllers\Controller;
use App\Mail\OfferEndingMail;
use App\Models\EmailTemplate;
use App\Models\User;
use App\Support\EmailSuppression;
use App\Support\Offer;
use App\Support\Timezone;
use App\Support\Typed;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Throwable;

/**
 * The three emails before the giveaway ends, inside the admin: when each one
 * goes out, who gets it, and the email itself as a pro will read it,
 * addressed to the admin with today's price and date.
 */
final class OfferNoticePreviewController extends Controller
{
    private const array LABELS = ['14d' => 'Two weeks before', '3d' => 'Three days before', '0d' => 'On the day'];

    /** The email that goes out next, or the one going out now. */
    public function index(): RedirectResponse
    {
        $ends = Offer::freeUntil();
        $stage = $ends instanceof CarbonImmutable ? SendOfferEndNotices::stageFor($ends, CarbonImmutable::now(Timezone::BUSINESS))
            ?? collect(array_keys(self::LABELS))->first(fn (string $key): bool => $this->goesOut($ends, $key)->isFuture())
            ?? '0d'
            : '14d';

        return to_route('admin.v2.offer-notices.preview', $stage);
    }

    public function show(Request $request, string $stage): InertiaResponse
    {
        $ends = Offer::freeUntil();
        $now = CarbonImmutable::now(Timezone::BUSINESS);
        $sending = (bool) config('offer.end_notices');
        // A stage whose day was missed still goes out until the next one starts.
        $current = $ends instanceof CarbonImmutable ? SendOfferEndNotices::stageFor($ends, $now) : null;

        // Who would get an email today: the same query the command runs,
        // without the bounced addresses it skips.
        $recipients = $ends instanceof CarbonImmutable ? SendOfferEndNotices::recipients($ends)
            ->get(['id', 'email'])
            ->reject(fn (User $user): bool => EmailSuppression::has($user->email)) : collect();

        $emails = $this->emailsFor($request, $ends, $sending, $current, $recipients);

        return Inertia::render('offer-notices/show', [
            'stage' => $stage,
            'emails' => $emails,
            'ends_on' => $ends instanceof CarbonImmutable ? Offer::freeUntilLongLabel() : null,
            'price' => Offer::priceKnown() ? Offer::priceAfter() : null,
            'from' => trim(config('mail.from.name').' <'.config('mail.from.address').'>'),
            'to' => $this->actor($request)->email,
            'plan_url' => url('/faq/plan'),
        ]);
    }

    /** The email alone, for the frame on the page. */
    public function html(Request $request, string $stage): Response
    {
        $html = new OfferEndingMail($this->actor($request), $this->template($stage))->render();
        // A link clicked in the preview opens in a new tab, not inside the frame.
        $html = preg_replace('/(<head[^>]*>)/', '$1<base target="_blank">', $html, 1);

        // The email follows the reader's dark mode. In the frame it follows the
        // admin's theme instead, which the computer's setting may not match.
        $theme = $request->query('theme');
        if ($theme === 'light' || $theme === 'dark') {
            $html = str_replace('@media (prefers-color-scheme: dark)', $theme === 'dark' ? '@media all' : '@media not all', (string) $html);
            $html = preg_replace('/<meta name="color-scheme" content="[^"]*">/', '<meta name="color-scheme" content="'.$theme.'">', $html, 1);
        }

        return response($html)->header('X-Robots-Tag', 'noindex');
    }

    /** One copy to the admin's own inbox, marked as a sample in the subject. */
    public function sample(Request $request, string $stage): RedirectResponse
    {
        $ends = Offer::freeUntil();
        if (! $ends instanceof CarbonImmutable) {
            return back()->withErrors(['sample' => 'No end date is set for the free period, so there is nothing to send.']);
        }

        $user = $this->actor($request);
        $goesOut = $this->goesOut($ends, $stage)->format('F j');

        try {
            Mail::to($user->email)->sendNow(new OfferEndingMail($user, $this->template($stage), $goesOut));
        } catch (Throwable $throwable) {
            Log::warning('offer notice sample failed', ['stage' => $stage, 'error' => $throwable->getMessage()]);

            return back()->withErrors(['sample' => 'The email could not be sent. Try again in a minute.']);
        }

        return back()->with('success', "Sent to {$user->email}.");
    }

    /**
     * Each closing email with when it goes out and who already got it.
     *
     * @param  Collection<(int|string), mixed>  $recipients
     * @return array{array{stage: '14d', label: 'Two weeks before', subject: string|null, preheader: 'What changes when your free access ends, and what each plan costs.', goes_out: non-falsy-string|null, goes_out_short: non-falsy-string|null, status: 'missed'|'paused'|'scheduled'|'sent'|'unscheduled', sent_count: int<0, max>, sent_on: non-falsy-string|null, waiting: int<0, max>}, array{stage: '3d', label: 'Three days before', subject: string|null, preheader: 'Pro or Workforce, each with a 7-day free trial.', goes_out: non-falsy-string|null, goes_out_short: non-falsy-string|null, status: 'missed'|'paused'|'scheduled'|'sent'|'unscheduled', sent_count: int<0, max>, sent_on: non-falsy-string|null, waiting: int<0, max>}, array{stage: '0d', label: 'On the day', subject: string|null, preheader: 'Your account and your customers are still here.', goes_out: non-falsy-string|null, goes_out_short: non-falsy-string|null, status: 'missed'|'paused'|'scheduled'|'sent'|'unscheduled', sent_count: int<0, max>, sent_on: non-falsy-string|null, waiting: int<0, max>}}
     */
    private function emailsFor(Request $request, ?CarbonImmutable $ends, bool $sending, ?string $current, Collection $recipients): array
    {
        $emails = [];
        foreach (SendOfferEndNotices::STAGES as $key => $templateKey) {
            $mail = new OfferEndingMail($this->actor($request), $this->template($key));
            $goesOut = $ends instanceof CarbonImmutable ? $this->goesOut($ends, $key) : null;
            $sent = $ends instanceof CarbonImmutable ? DB::table('offer_notices')->where('stage', $key)->where('offer_ends_on', $ends->toDateString())->get(['user_id', 'sent_at']) : collect();
            $sentTo = $sent->pluck('user_id')->flip();

            $emails[] = [
                'stage' => $key,
                'label' => self::LABELS[$key],
                'subject' => $mail->envelope()->subject,
                'preheader' => OfferEndingMail::PREHEADERS[$templateKey],
                'goes_out' => $goesOut instanceof CarbonImmutable ? $goesOut->format('l, F j, g:i A').' Central' : null,
                'goes_out_short' => $goesOut?->format('M j'),
                'status' => $this->statusOf($goesOut, $sent->isNotEmpty(), $sending, $current === $key),
                'sent_count' => $sent->count(),
                'sent_on' => $sent->isEmpty() ? null
                    : CarbonImmutable::parse(Typed::string($sent->min('sent_at')))->setTimezone(Timezone::BUSINESS)->format('F j'),
                'waiting' => $recipients->reject(fn (User $user): bool => isset($sentTo[$user->id]))->count(),
            ];
        }

        return $emails;
    }

    /**
     * Unscheduled with no end date; sent; paused while sending is off; scheduled when ahead or due now; missed.
     *
     * @return 'missed'|'paused'|'scheduled'|'sent'|'unscheduled'
     */
    private function statusOf(?CarbonImmutable $goesOut, bool $sent, bool $sending, bool $dueNow): string
    {
        return match (true) {
            ! $goesOut instanceof CarbonImmutable => 'unscheduled',
            $sent => 'sent',
            ! $sending => 'paused',
            $goesOut->isFuture() || $dueNow => 'scheduled',
            default => 'missed',
        };
    }

    private function template(string $stage): EmailTemplate
    {
        return EmailTemplate::query()->whereNull('company_id')
            ->where('key', SendOfferEndNotices::STAGES[$stage] ?? abort(404))->firstOrFail();
    }

    /** 10:00 in Mississippi, as many days before the end as the stage says. */
    private function goesOut(CarbonImmutable $ends, string $stage): CarbonImmutable
    {
        return CarbonImmutable::parse($ends->toDateString(), Timezone::BUSINESS)
            ->subDays(SendOfferEndNotices::DAYS_BEFORE[$stage] ?? 0)
            ->setTime(10, 0);
    }
}
