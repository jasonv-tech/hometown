<?php

declare(strict_types=1);

namespace App\Console\Commands\Platform;

use App\Enums\Platform\ApiTenantStatus;
use App\Mail\Platform\TermsPendingMail;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use App\Support\LegalTerms;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Mail;

/**
 * Daily: the owner of an account still calling, active or past due, with a live key and without the terms
 * in force gets an email, again every platform.legal.reminder_every_days, until they accept or the live
 * keys stop.
 */
final class LegalReminders extends Command
{
    protected $signature = 'platform:legal-reminders';

    protected $description = 'Remind owners with live keys to accept the API Terms in force';

    public function handle(): int
    {
        $sent = 0;
        $every = config()->integer('platform.legal.reminder_every_days');
        $graceEnds = LegalTerms::graceEndsAt()->format('F j, Y');
        ApiTenant::query()->whereIn('status', [ApiTenantStatus::Active, ApiTenantStatus::PastDue])
            ->where(static fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->whereNull('terms_version')->orWhere('terms_version', '!=', LegalTerms::current()))
            ->whereExists(static fn (QueryBuilder $q): \Illuminate\Contracts\Database\Query\Builder => $q->from('api_keys')->whereColumn('api_keys.api_tenant_id', 'api_tenants.id')->where('environment', 'live')->whereNull('revoked_at'))
            ->with('owner')->each(function (ApiTenant $tenant) use ($every, $graceEnds, &$sent): void {
                $recent = ApiTenantEvent::query()->where('api_tenant_id', $tenant->id)->where('event', 'terms_reminder_sent')->where('created_at', '>', now()->subDays($every))->exists();
                $email = (string) $tenant->owner?->email;
                if ($recent || $email === '') {
                    return;
                }

                Mail::to($email)->queue(new TermsPendingMail($tenant, LegalTerms::current(), $graceEnds, LegalTerms::links()));
                ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'terms_reminder_sent', 'details' => ['version' => LegalTerms::current()]]);
                $sent++;
            });
        $this->info("Sent {$sent} terms reminders.");

        return self::SUCCESS;
    }
}
