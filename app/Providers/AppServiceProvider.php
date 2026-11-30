<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Entitlements\EntitlementResolver;
use App\Actions\Oauth\InstallAppAction;
use App\Contracts\Billing\BillingGatewayContract;
use App\Contracts\Entitlements\EntitlementResolverContract;
use App\Contracts\Services\AiClientContract;
use App\Contracts\Services\EmailProviderContract;
use App\Contracts\Services\HostResolverContract;
use App\Contracts\Services\SmsServiceContract;
use App\Domain\Credits\PricingCatalog;
use App\Enums\Platform\BusinessScope;
use App\Events\Invoices\InvoicePaid;
use App\Events\Invoices\InvoiceRefunded;
use App\Events\Support\SupportMessageReplied;
use App\Events\Support\SupportTicketCreated;
use App\Listeners\Money\SettleReferralsOnInvoices;
use App\Mail\ResetPasswordMail;
use App\Models\ActivityEntry;
use App\Models\AiModelPrice;
use App\Models\AiUsageDaily;
use App\Models\AiUsageEvent;
use App\Models\Appointment;
use App\Models\Campaign;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\ClientInvite;
use App\Models\Company;
use App\Models\CrmNote;
use App\Models\CrmTask;
use App\Models\Customer;
use App\Models\Deal;
use App\Models\EmailMessage;
use App\Models\EmailTemplate;
use App\Models\Entitlement;
use App\Models\Expense;
use App\Models\JobPhoto;
use App\Models\Lead;
use App\Models\Listing;
use App\Models\Notification;
use App\Models\Oauth\OauthClient;
use App\Models\Payment;
use App\Models\PersonalAccessToken;
use App\Models\Platform\ApiTenant;
use App\Models\Project;
use App\Models\QuickBookingDraft;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\Models\SmsMessage;
use App\Models\SmsTemplate;
use App\Models\Store\Plugin;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\UserQuest;
use App\Observers\AppointmentObserver;
use App\Observers\ChatMessageObserver;
use App\Observers\CompanyObserver;
use App\Observers\NotificationObserver;
use App\Observers\UserObserver;
use App\Observers\UserQuestObserver;
use App\Services\Billing\StripeBillingGateway;
use App\Services\Crm\ResendEmailService;
use App\Services\Crm\TelnyxSmsService;
use App\Services\Llm\OpenAiClient;
use App\Services\Net\DnsHostResolver;
use App\Services\Platform\WebhookUrlValidator;
use App\Support\Ai\AiContext;
use App\Support\EmailSuppression;
use App\Support\Typed;
use Carbon\CarbonInterval;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Events\AccessTokenCreated;
use Laravel\Passport\Passport;
use Laravel\Sanctum\Sanctum;
use Override;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\Mime\Address;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    #[Override]
    public function register(): void
    {
        // OAuth routes are ours (routes/oauth.php): the consent on the web host, the token on the API host.
        Passport::ignoreRoutes();

        // The only door to the model, and who is calling through it. The context is scoped: the queue
        // worker empties it before every job.
        $this->app->singleton(AiClientContract::class, OpenAiClient::class);
        $this->app->singleton(HostResolverContract::class, DnsHostResolver::class);
        $this->app->bind(WebhookUrlValidator::class, static fn (Application $app): WebhookUrlValidator => new WebhookUrlValidator($app->make(HostResolverContract::class)));
        $this->app->scoped(AiContext::class);

        $this->registerBilling();
        $this->app->bind(SmsServiceContract::class, TelnyxSmsService::class);
        $this->app->bind(EmailProviderContract::class, ResendEmailService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        SupportTicket::created(static fn (SupportTicket $ticket): mixed => event(new SupportTicketCreated($ticket)));
        SupportMessage::created(static fn (SupportMessage $message): mixed => event(new SupportMessageReplied($message)));
        ResetPassword::toMailUsing(static fn (mixed $user, string $token): ResetPasswordMail => new ResetPasswordMail(url('/reset-password/'.$token.'?email='.urlencode(Typed::string(data_get($user, 'email')))))->to(Typed::string(data_get($user, 'email'))));

        $this->guardAgainstDeadMailboxes();

        $this->mapMorphs();

        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        // Model Observers for domain events
        Appointment::observe(AppointmentObserver::class);
        Company::observe(CompanyObserver::class);
        Notification::observe(NotificationObserver::class);
        User::observe(UserObserver::class);
        UserQuest::observe(UserQuestObserver::class);
        ChatMessage::observe(ChatMessageObserver::class);

        $this->limitSignIns();

        $this->registerOauth();
        Event::listen(InvoicePaid::class, [SettleReferralsOnInvoices::class, 'paid']);
        Event::listen(InvoiceRefunded::class, [SettleReferralsOnInvoices::class, 'refunded']);
        RateLimiter::for('auth-social', fn (Request $request): Limit => Limit::perMinute(30)->by('social:'.$request->ip()));
    }

    /** The short names stored for each model in polymorphic columns. */
    private function mapMorphs(): void
    {
        Relation::morphMap([
            'user' => User::class,
            // Legacy rows stored 'User' (bare, no namespace) before the morphMap was formalised, alias both spellings
            // so eager-loads don't crash.
            'User' => User::class,
            'appointment' => Appointment::class,
            'entitlement' => Entitlement::class,
            'api_tenant' => ApiTenant::class,
            'plugin' => Plugin::class,
            'listing' => Listing::class,
            'company' => Company::class,
            'chat_thread' => ChatThread::class,
            'chat_message' => ChatMessage::class,
            'notification' => Notification::class,
            'project' => Project::class,
            'customer' => Customer::class,
            'lead' => Lead::class,
            'deal' => Deal::class,
            'crm_task' => CrmTask::class,
            'crm_note' => CrmNote::class,
            'activity_entry' => ActivityEntry::class,
            'quote' => Quote::class,
            'quote_item' => QuoteItem::class,
            'payment' => Payment::class,
            'sms_message' => SmsMessage::class,
            'email_message' => EmailMessage::class,
            'client_invite' => ClientInvite::class,
            'quick_booking_draft' => QuickBookingDraft::class,
            'job_photo' => JobPhoto::class,
            'expense' => Expense::class,
            'campaign' => Campaign::class,
            'email_template' => EmailTemplate::class,
            'sms_template' => SmsTemplate::class,
            'team_member' => TeamMember::class,
            'ai_model_price' => AiModelPrice::class,
            'ai_usage_event' => AiUsageEvent::class,
            'ai_usage_daily' => AiUsageDaily::class,
        ]);
    }

    /** The rate limits on sign-in and password reset. */
    private function limitSignIns(): void
    {
        // Phase 9, password reset throttle keyed on IP + email so an attacker behind a single proxy can't lock out a
        // victim's email by burning the global IP throttle. 5 attempts per minute per (ip,email) pair.
        RateLimiter::for('password-reset-send', function (Request $request): Limit {
            $email = strtolower($request->string('email', '')->toString());

            return Limit::perMinute(5)->by($request->ip().'|'.$email);
        });

        // Login/register keyed on (ip,email) instead of bare IP: mobile users behind carrier CGNAT share IPs, and
        // shipped builds render a 429 as a misleading "connection problem". The per-IP ceiling still caps
        // credential-stuffing sweeps that rotate emails.
        RateLimiter::for('auth-credentials', function (Request $request): array {
            $email = strtolower(trim($request->string('email', '')->toString()));

            return [
                Limit::perMinute(5)->by('cred:'.$request->ip().'|'.$email),
                Limit::perMinute(50)->by('cred-ip:'.$request->ip()),
            ];
        });
    }

    /**
     * Stop writing to mailboxes that do not exist, wherever the send comes from, and learn a new one the first time the
     * server refuses it. notifications@wfskills.com and jasonvanzant@wfskills.com bounced daily for weeks across four
     * different Mailables, reminders, stale warnings, auto-cancels. More in docs/internal/audit/AppServiceProvider.md.
     */
    private function guardAgainstDeadMailboxes(): void
    {
        Event::listen(function (MessageSending $event): ?false {
            if (! EmailSuppression::blocks($event->message->getTo())) {
                return null;
            }

            Log::info('[Mail] Skipped a send to a suppressed address.', [
                'to' => array_map(
                    fn (Address $a): string => $a->getAddress(),
                    $event->message->getTo(),
                ),
            ]);

            return false;
        });

        Queue::failing(function (JobFailed $event): void {
            $address = EmailSuppression::permanentlyRejected($event->exception);
            if ($address !== null) {
                EmailSuppression::add($address, $event->exception->getMessage());
            }
        });
    }

    /** The Estimate API's billing: the catalog from config and Stripe behind the gateway contract. */
    private function registerBilling(): void
    {
        $this->app->singleton(PricingCatalog::class, static fn (): PricingCatalog => new PricingCatalog(
            (array) config('platform.packs', []),
            (array) config('platform.plans', []),
            (array) config('platform.credit_minor_units', ['usd' => 1]),
        ));
        $this->app->bind(BillingGatewayContract::class, StripeBillingGateway::class);
        $this->app->bind(EntitlementResolverContract::class, EntitlementResolver::class);
    }

    /** Authorization code with PKCE only, short access tokens, rotating refresh tokens, and the business scopes. */
    private function registerOauth(): void
    {
        Passport::useClientModel(OauthClient::class);
        Passport::tokensCan(array_combine(BusinessScope::values(), BusinessScope::values()));
        Passport::tokensExpireIn(CarbonInterval::minutes(60));
        Passport::refreshTokensExpireIn(CarbonInterval::days(30));
        Passport::authorizationView(static fn (array $parameters): SymfonyResponse => response(view('oauth.authorize', $parameters)));
        RateLimiter::for('oauth-token', static fn (Request $request): Limit => Limit::perMinute(10)->by('oauth-token:'.Typed::string($request->input('client_id')).':'.$request->ip()));
        RateLimiter::for('oauth-authorize', static fn (Request $request): Limit => Limit::perMinute(30)->by('oauth-authorize:'.Typed::string($request->user()?->getAuthIdentifier() ?? $request->ip())));
        Event::listen(AccessTokenCreated::class, static function (AccessTokenCreated $created): void {
            resolve(InstallAppAction::class)->execute($created->tokenId, $created->clientId, $created->userId);
        });
    }
}
