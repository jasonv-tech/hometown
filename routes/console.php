<?php

declare(strict_types=1);

use App\Actions\Credits\GrantFreeLiveCreditsAction;
use App\Actions\Crm\SendCampaignAction;
use App\Contracts\Services\ChurnRiskServiceContract;
use App\Contracts\Services\CustomerHealthScoreServiceContract;
use App\Jobs\Billing\ExpireCreditLotsJob;
use App\Jobs\Billing\PushMeterBatchJob;
use App\Jobs\Billing\ReconcileLedgerJob;
use App\Jobs\Billing\ReconcileMeterJob;
use App\Jobs\Moderation\ExpireStrikesJob;
use App\Jobs\Moderation\LiftExpiredSuspensionsJob;
use App\Jobs\Moderation\SweepPendingModerationJob;
use App\Jobs\Platform\PruneApiEventsJob;
use App\Jobs\Platform\ReportRecordsStoredJob;
use App\Jobs\SyncGoogleCalendars;
use App\Models\Campaign;
use App\Models\Customer;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\CreditLot;
use App\Models\Platform\MeterBatch;
use App\Support\Offer;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('ranks:update')->daily();

// Appointment notices: the day before, the hour before, a review request and the pro's morning agenda.
Schedule::command('appointments:reminders day_before')->dailyAt('09:00');
Schedule::command('appointments:reminders hour_before')->everyFifteenMinutes();
Schedule::command('appointments:reminders review_reminder')->dailyAt('14:00');
Schedule::command('appointments:reminders morning_agenda')->dailyAt('07:00');

// A job past its date gets a warning on its first two days and is cancelled on the third.
Schedule::command('appointments:autocheck')
    ->dailyAt('10:00')
    ->name('appointments:stale-followup')
    ->withoutOverlapping();

// A text conversation with an open job closes after two weeks without a word from either side.
Schedule::command('conversations:close-inactive')
    ->dailyAt('10:30')
    ->name('conversations:close-inactive')
    ->withoutOverlapping();

// Homie takes a text conversation the pro only opened, 5 minutes after the customer answers. One the pro
// answers by hand stays theirs until they switch Homie on.
Schedule::command('sms:reactivate-ai 5')
    ->everyMinute()
    ->name('sms:reactivate-ai')
    ->withoutOverlapping();

Schedule::job(new SyncGoogleCalendars)->everyFifteenMinutes();

Schedule::call(function (): void {
    DB::table('cache')->where('expiration', '<', time())->delete();
    DB::table('sessions')->where('last_activity', '<', time() - 86400 * 7)->delete();
})->dailyAt('04:00')->name('housekeeping:prune-cache-sessions');

Schedule::call(function (): void {
    if (! config('features.campaigns_enabled.enabled', false)) {
        return;
    }

    $due = Campaign::where('status', 'scheduled')
        ->where('scheduled_at', '<=', now())
        ->get();
    foreach ($due as $campaign) {
        dispatch(static function () use ($campaign): void {
            resolve(SendCampaignAction::class)->execute($campaign);
        });
    }
})->everyMinute()->name('crm:send-scheduled-campaigns')->withoutOverlapping();

Schedule::call(function (): void {
    if (! config('features.ai_health_score.enabled', false)) {
        return;
    }

    $ids = Customer::whereNotNull('company_id')
        ->where(static fn (Builder $query): Illuminate\Contracts\Database\Query\Builder => $query->whereNull('health_score')->orWhere('updated_at', '<', now()->subDay()))
        ->limit(500)
        ->pluck('id')
        ->all();
    if ($ids !== []) {
        resolve(CustomerHealthScoreServiceContract::class)->refreshBatch(array_map(Typed::int(...), array_values($ids)));
    }
})->dailyAt('02:00')->name('crm:refresh-health-scores');

Schedule::call(function (): void {
    if (! config('features.ai_churn_risk.enabled', false)) {
        return;
    }

    $ids = Customer::whereNotNull('company_id')
        ->where('lifecycle_stage', 'active')
        ->limit(500)
        ->pluck('id')
        ->all();
    if ($ids !== []) {
        resolve(ChurnRiskServiceContract::class)->refreshBatch(array_map(Typed::int(...), array_values($ids)));
    }
})->weeklyOn(1, '03:00')->name('crm:refresh-churn-risk');

// Moderation: strikes that expired, suspensions that ended, and the content waiting for review.
Schedule::job(new ExpireStrikesJob)
    ->dailyAt('02:15')
    ->name('moderation:expire-strikes')
    ->withoutOverlapping();
Schedule::job(new LiftExpiredSuspensionsJob)
    ->everyFiveMinutes()
    ->name('moderation:lift-expired-suspensions')
    ->withoutOverlapping();
Schedule::job(new SweepPendingModerationJob)
    ->cron('0 */2 * * *')
    ->name('moderation:sweep-pending')
    ->withoutOverlapping();

// The app's sync replays a request within a day; an older key is never asked for again.
Schedule::call(function (): void {
    DB::table('app_idempotency_keys')
        ->where('created_at', '<', now()->subDay())
        ->delete();
})->dailyAt('03:00')->name('app:prune-idempotency-keys');

// AI usage: yesterday's calls are added up before the purge, and a model with no price is flagged.
Schedule::command('ai:usage:rollup')->dailyAt('00:30')->withoutOverlapping();
Schedule::command('ai:usage:purge --days=90')->dailyAt('01:00')->withoutOverlapping();
Schedule::command('ai:prices:check')->dailyAt('08:00');

// Webhook idempotency logs: an event id that old will not be retried again.
Schedule::command('stripe:events:prune --days=90')->dailyAt('02:30');
Schedule::command('revenuecat:events:prune --days=90')->dailyAt('02:35');

// A failed job reaches a person within fifteen minutes, by mail and in the ops log.
Schedule::command('ops:check-failed-jobs')->everyFifteenMinutes()->withoutOverlapping();

// The three emails before the launch giveaway ends; OFFER_END_NOTICES=false stops them.
Schedule::command('offer:send-end-notices')->dailyAt('10:00')->timezone(Timezone::BUSINESS)->withoutOverlapping();
// The launch letter and the welcome email; each does nothing until LAUNCH_EMAILS is on and its day has come.
Schedule::command('launch:send letter')->dailyAt('09:00')->timezone(Timezone::BUSINESS)->withoutOverlapping();
Schedule::command('launch:send welcome')->dailyAt('09:30')->timezone(Timezone::BUSINESS)->withoutOverlapping();
Schedule::command('developers:settle-payouts')->monthlyOn(1, '06:00')->timezone('UTC')->withoutOverlapping();
Schedule::command('google:purge-expired')->dailyAt('04:10')->timezone('UTC')->withoutOverlapping();
Schedule::command('offer:cutover-report')->dailyAt('10:15')->timezone(Timezone::BUSINESS)->when(static fn (): bool => Offer::isFree());

// The Estimate API: keys, estimates, holds, anomalies, notices, legal reminders and retention.
Schedule::command('platform:prune-idempotency-keys')->hourly()->withoutOverlapping();
Schedule::command('platform:purge-estimates')->dailyAt('03:10')->withoutOverlapping();
Schedule::command('platform:release-stale-holds')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('platform:detect-anomalies')->everyFiveMinutes()->withoutOverlapping();
Schedule::job(new PruneApiEventsJob, 'webhooks')->dailyAt('04:20')->name('platform:prune-api-events')->withoutOverlapping();
Schedule::command('platform:notify-balances')->hourly()->withoutOverlapping();
Schedule::command('platform:notify-expiring-keys')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('platform:legal-reminders')->dailyAt('08:30')->withoutOverlapping();
Schedule::command('platform:purge-records')->dailyAt('03:25')->withoutOverlapping();
Schedule::command('platform:purge-request-logs')->dailyAt('03:20')->withoutOverlapping();
Schedule::job(new ReportRecordsStoredJob, 'default')->dailyAt('00:15')->name('platform:report-records-stored')->withoutOverlapping();

// Estimate API billing, on the billing queue: usage to Stripe's meter, nightly reconciliations,
// expired lots, the monthly free credits, and the events and Credit Grants that did not go through.
Artisan::command('billing:push-meter', function (): void {
    dispatch(new PushMeterBatchJob);
})->purpose("Send usage to Stripe's meter");
Artisan::command('billing:reconcile {day? : Y-m-d, yesterday by default}', function (?string $day = null): void {
    dispatch(new ReconcileMeterJob($day));
})->purpose("Compare a day of Stripe's meter with the ledger");
Artisan::command('billing:reconcile-ledger', function (): void {
    dispatch(new ReconcileLedgerJob);
})->purpose('Check that the credit ledger adds up');
Artisan::command('credits:expire-lots', function (): void {
    dispatch(new ExpireCreditLotsJob);
})->purpose('Empty credit lots past their expiry');
Artisan::command('credits:grant-free-live', function (GrantFreeLiveCreditsAction $free): void {
    $made = 0;
    ApiTenant::query()->whereIn('origin', ['portal', 'community'])->eachById(static function (ApiTenant $tenant) use ($free, &$made): void {
        $lot = rescue(static fn (): ?CreditLot => $free->execute($tenant));
        $made += $lot?->wasRecentlyCreated === true ? 1 : 0;
    });
    $this->info("{$made} accounts got this month's free credits.");
})->purpose("Grant this month's free credits");
Schedule::command('billing:push-meter')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('billing:reconcile')->dailyAt('03:30')->timezone('UTC')->withoutOverlapping();
Schedule::command('billing:reconcile-ledger')->dailyAt('03:45')->timezone('UTC')->withoutOverlapping();
Schedule::command('billing:retry-events')->everyTenMinutes()->withoutOverlapping();
Schedule::command('billing:mirror-grants')->everyTenMinutes()->withoutOverlapping();
Schedule::command('model:prune', ['--model' => [MeterBatch::class]])->dailyAt('03:50')->withoutOverlapping();
Schedule::command('credits:expire-lots')->dailyAt('00:10')->withoutOverlapping();
// Hourly, because the month starts at a different hour in each tenant's time zone.
Schedule::command('credits:grant-free-live')->hourly()->withoutOverlapping();
