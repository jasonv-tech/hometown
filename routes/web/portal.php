<?php

declare(strict_types=1);

use App\Http\Controllers\Api\App\ServiceRequestController;
use App\Http\Controllers\Api\StreamingChatController;
use App\Http\Controllers\BecomeClientController;
use App\Http\Controllers\BecomeContractorController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\ProfileSwitchController;
use App\Http\Controllers\Web\ChatPortalController;
use App\Http\Controllers\Web\ChatPortalMessagesController;
use App\Http\Controllers\Web\Client\AccountController;
use App\Http\Controllers\Web\Client\ActivityController;
use App\Http\Controllers\Web\Client\AddressController;
use App\Http\Controllers\Web\Client\AppointmentsController;
use App\Http\Controllers\Web\Client\ChatController;
use App\Http\Controllers\Web\Client\FavoritesController;
use App\Http\Controllers\Web\Client\NotificationsController;
use App\Http\Controllers\Web\Client\QuotesController;
use App\Http\Controllers\Web\Contractor\AnalyticsController;
use App\Http\Controllers\Web\Contractor\AssistantController;
use App\Http\Controllers\Web\Contractor\BusinessKeysController;
use App\Http\Controllers\Web\Contractor\CalculatorController;
use App\Http\Controllers\Web\Contractor\CompanyLogoController;
use App\Http\Controllers\Web\Contractor\CrmCustomerController;
use App\Http\Controllers\Web\Contractor\CrmLeadController;
use App\Http\Controllers\Web\Contractor\CrmQuoteController;
use App\Http\Controllers\Web\Contractor\CrmTaskController;
use App\Http\Controllers\Web\Contractor\EarningsController;
use App\Http\Controllers\Web\Contractor\InvitesController;
use App\Http\Controllers\Web\Contractor\InvoicesController;
use App\Http\Controllers\Web\Contractor\LeaderboardController;
use App\Http\Controllers\Web\Contractor\NetworkController;
use App\Http\Controllers\Web\Contractor\PaymentsController;
use App\Http\Controllers\Web\Contractor\PublicProfileController;
use App\Http\Controllers\Web\Contractor\QuickBookingController;
use App\Http\Controllers\Web\Contractor\ReferralsController;
use App\Http\Controllers\Web\Contractor\ReviewsController;
use App\Http\Controllers\Web\Contractor\ServiceRequestPageController;
use App\Http\Controllers\Web\Contractor\Store\StoreController;
use App\Http\Controllers\Web\Contractor\VerificationController;
use App\Http\Controllers\Web\ContractorCalendarController;
use App\Http\Controllers\Web\ContractorDayController;
use App\Http\Controllers\Web\ContractorMessagesController;
use App\Http\Controllers\Web\ContractorProjectsController;
use App\Http\Controllers\Web\Developer\AppsController;
use App\Http\Controllers\Web\Developer\BillingController;
use App\Http\Controllers\Web\Developer\BillingPurchaseController;
use App\Http\Controllers\Web\Developer\DashboardController;
use App\Http\Controllers\Web\Developer\KeysController;
use App\Http\Controllers\Web\Developer\LegalController;
use App\Http\Controllers\Web\Developer\LogsController;
use App\Http\Controllers\Web\Developer\PayoutsController;
use App\Http\Controllers\Web\Developer\PlaygroundController;
use App\Http\Controllers\Web\Developer\ProgramController;
use App\Http\Controllers\Web\Developer\RetentionController;
use App\Http\Controllers\Web\Developer\SignupController;
use App\Http\Controllers\Web\Developer\UsageController;
use App\Http\Controllers\Web\DeveloperRecordsController;
use App\Http\Controllers\Web\DeveloperWebhooksController;
use App\Http\Controllers\Web\NotificationSettingsController;
use App\Http\Controllers\Web\PortalAccountController;
use App\Http\Controllers\Web\PortalController;
use App\Http\Controllers\Web\PortalSupportController;
use App\Http\Controllers\Web\ProfileCompletenessController;
use App\Http\Controllers\Web\ProfileQuickUpdateController;
use App\Http\Middleware\CheckUserQuests;
use App\Http\Middleware\SpeakTheAccountsLanguage;
use Illuminate\Support\Facades\Route;

// The portal, behind a session
Route::middleware(['auth', CheckUserQuests::class, 'profile.context'])->group(function (): void {
    // Switching between the contractor and client profiles, for every signed-in user
    Route::post('/portal/profile/switch', [ProfileSwitchController::class, 'switch'])->name('portal.profile.switch');

    // A client becoming a contractor
    Route::get('/portal/become-contractor', [BecomeContractorController::class, 'show'])->name('portal.become-contractor');
    Route::post('/portal/become-contractor/start', [BecomeContractorController::class, 'start'])->name('portal.become-contractor.start');

    // A contractor turning on the client profile
    Route::get('/portal/become-client', [BecomeClientController::class, 'show'])->name('portal.become-client');
    Route::post('/portal/become-client/start', [BecomeClientController::class, 'start'])->name('portal.become-client.start');

    // The contractor portal
    Route::middleware(['contractor', 'panel.on'])->group(function (): void {
        Route::get('/portal/contractor', [PortalController::class, 'contractorDashboard'])->name('portal.contractor');
        Route::get('/portal/contractor/onboarding', [PortalController::class, 'contractorOnboarding'])->name('portal.contractor.onboarding');
        Route::get('/portal/contractor/store', [StoreController::class, 'index'])->name('portal.contractor.store');
        Route::get('/portal/contractor/store/installed', [StoreController::class, 'installed'])->name('portal.contractor.store.installed');
        Route::get('/portal/contractor/store/{slug}', [StoreController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('portal.contractor.store.plugin');
        Route::post('/portal/contractor/api/store/{slug}/install', [StoreController::class, 'install'])->middleware('throttle:20,1');
        Route::delete('/portal/contractor/api/store/{slug}/install', [StoreController::class, 'uninstall']);
        Route::patch('/portal/contractor/api/store/{slug}/settings', [StoreController::class, 'settings'])->middleware('throttle:30,1');
        Route::put('/portal/contractor/api/store/{slug}/rating', [StoreController::class, 'rate'])->middleware('throttle:20,1');
        Route::post('/portal/contractor/api/store/{slug}/checkout', [StoreController::class, 'checkout'])->middleware(['throttle:10,1', 'password.confirm']);
        Route::get('/portal/contractor/developer', [BusinessKeysController::class, 'show'])->name('portal.contractor.developer');
        Route::post('/portal/contractor/api/developer/keys', [BusinessKeysController::class, 'store'])->middleware(['throttle:10,1', 'password.confirm']);
        Route::post('/portal/contractor/api/developer/keys/{key}/rotate', [BusinessKeysController::class, 'rotate'])->middleware(['throttle:10,1', 'password.confirm']);
        Route::post('/portal/contractor/api/developer/keys/{key}/revoke', [BusinessKeysController::class, 'revoke'])->middleware(['throttle:10,1', 'password.confirm']);
        Route::post('/portal/contractor/api/developer/apps/{install}/disconnect', [BusinessKeysController::class, 'disconnect'])->whereNumber('install')->middleware('throttle:10,1');
        Route::get('/portal/contractor/service-requests', ServiceRequestPageController::class)->name('portal.contractor.service-requests');
        Route::post('/portal/contractor/api/service-requests', [ServiceRequestController::class, 'store'])->middleware('throttle:10,1');
        Route::get('/portal/contractor/calculator', [CalculatorController::class, 'show'])->name('portal.contractor.calculator');
        Route::post('/portal/contractor/api/calculator/quote', [CalculatorController::class, 'quote'])->middleware('throttle:60,1')->name('portal.contractor.calculator.quote');

        // Web Onboarding API routes (using session auth instead of sanctum)
        Route::get('/api/onboarding/progress', [OnboardingController::class, 'progress'])->name('web.onboarding.progress');
        Route::post('/api/onboarding/update', [OnboardingController::class, 'update'])->name('web.onboarding.update');
        Route::get('/portal/contractor/daily-briefing', [ContractorDayController::class, 'dailyBriefing'])->name('portal.contractor.daily-briefing');
        Route::get('/portal/contractor/end-of-day', [ContractorDayController::class, 'endOfDaySummary'])->name('portal.contractor.end-of-day');
        Route::get('/portal/contractor/quests', [PortalController::class, 'contractorQuests'])->name('portal.contractor.quests');

        // Contractor Projects
        Route::get('/portal/contractor/projects', [ContractorProjectsController::class, 'index'])->name('portal.contractor.projects');
        // One way to put a job on the calendar: Schedule a job, with the customer on file and the hour checked.
        Route::redirect('/portal/contractor/projects/new', '/portal/contractor/quick-schedule')->name('portal.contractor.projects.new');
        Route::get('/portal/contractor/projects/{id}', [ContractorProjectsController::class, 'show'])->whereNumber('id')->name('portal.contractor.projects.show');
        Route::post('/portal/contractor/projects/{id}/status', [ContractorProjectsController::class, 'updateStatus'])->name('portal.contractor.projects.status');
        Route::post('/portal/contractor/projects/{id}/accept', [ContractorProjectsController::class, 'accept'])->name('portal.contractor.projects.accept');
        Route::post('/portal/contractor/projects/{id}/price', [ContractorProjectsController::class, 'setPrice'])->whereNumber('id')->name('portal.contractor.projects.price');
        Route::post('/portal/contractor/projects/{id}/address', [ContractorProjectsController::class, 'giveAddress'])->whereNumber('id')->middleware('throttle:20,1')->name('portal.contractor.projects.address');
        Route::post('/portal/contractor/projects/{id}/reschedule', [ContractorProjectsController::class, 'reschedule'])->whereNumber('id')->middleware('throttle:20,1')->name('portal.contractor.projects.reschedule');

        // Contractor Calendar
        Route::get('/portal/contractor/calendar', [ContractorCalendarController::class, 'index'])->name('portal.contractor.calendar');
        Route::post('/portal/contractor/calendar/global', [ContractorCalendarController::class, 'updateGlobal'])->name('portal.contractor.calendar.global');

        // Contractor Messages (Client Chats)
        Route::get('/portal/contractor/messages', [ContractorMessagesController::class, 'index'])->name('portal.contractor.messages');
        Route::get('/portal/contractor/messages/list', [ContractorMessagesController::class, 'list'])->name('portal.contractor.messages.list');
        Route::get('/portal/contractor/messages/{threadId}', [ContractorMessagesController::class, 'show'])->whereNumber('threadId')->name('portal.contractor.messages.show');
        Route::post('/portal/contractor/messages/{threadId}/send', [ContractorMessagesController::class, 'sendMessage'])->whereNumber('threadId')->middleware('throttle:30,1')->name('portal.contractor.messages.send');
        Route::get('/portal/contractor/messages/{threadId}/get', [ContractorMessagesController::class, 'getMessages'])->whereNumber('threadId')->name('portal.contractor.messages.get');
        Route::post('/portal/contractor/messages/{threadId}/homie', [ContractorMessagesController::class, 'homie'])->whereNumber('threadId')->middleware('throttle:30,1')->name('portal.contractor.messages.homie');

        // Portal v2: analytics, reviews, invoices, earnings, referrals and network
        Route::get('/portal/contractor/analytics', [AnalyticsController::class, 'index'])->name('portal.contractor.analytics');
        Route::get('/portal/contractor/reviews', [ReviewsController::class, 'index'])->name('portal.contractor.reviews');
        Route::get('/portal/contractor/api/reviews/requestable', [ReviewsController::class, 'requestable'])->name('portal.contractor.reviews.requestable');
        Route::post('/portal/contractor/api/reviews/request', [ReviewsController::class, 'request'])->middleware('throttle:20,1')->name('portal.contractor.reviews.request');
        Route::get('/portal/contractor/invoices', [InvoicesController::class, 'index'])->name('portal.contractor.invoices');
        Route::get('/portal/contractor/invoices/{invoice}', [InvoicesController::class, 'show'])->name('portal.contractor.invoices.show');
        Route::post('/portal/contractor/invoices', [InvoicesController::class, 'store'])->middleware('throttle:10,1')->name('portal.contractor.invoices.store');
        Route::post('/portal/contractor/invoices/{invoice}/mark-paid', [InvoicesController::class, 'markPaid'])->name('portal.contractor.invoices.mark-paid');
        Route::post('/portal/contractor/invoices/{invoice}/void', [InvoicesController::class, 'void'])->name('portal.contractor.invoices.void');
        Route::get('/portal/contractor/invoices/{invoice}/pdf', [InvoicesController::class, 'pdf'])->name('portal.contractor.invoices.pdf');
        Route::get('/portal/contractor/earnings', [EarningsController::class, 'index'])->name('portal.contractor.earnings');
        Route::post('/portal/contractor/api/earnings-goal', [EarningsController::class, 'saveGoal'])->middleware('throttle:20,1')->name('portal.contractor.earnings.goal');
        Route::get('/portal/contractor/leaderboard', [LeaderboardController::class, 'index'])->name('portal.contractor.leaderboard');
        // Social surface, behind the `contractor.verified` middleware.
        // Unverified contractors fall through to /portal/contractor/verification with a flash message.
        // Their own CRM (above and below this block) stays open without verification.
        Route::middleware('contractor.verified')->group(function (): void {
            Route::get('/portal/contractor/referrals', [ReferralsController::class, 'index'])->name('portal.contractor.referrals');
            Route::post('/portal/contractor/referrals', [ReferralsController::class, 'pass'])->middleware('throttle:10,1')->name('portal.contractor.referrals.pass');
            Route::post('/portal/contractor/referrals/{referral}/accept', [ReferralsController::class, 'accept'])->name('portal.contractor.referrals.accept');
            Route::post('/portal/contractor/referrals/{referral}/cancel', [ReferralsController::class, 'cancel'])->name('portal.contractor.referrals.cancel');
            Route::post('/portal/contractor/referrals/settlements/{settlement}/settle', [ReferralsController::class, 'settle'])->middleware('throttle:10,1')->name('portal.contractor.referrals.settle');
            Route::get('/portal/contractor/network', [NetworkController::class, 'index'])->name('portal.contractor.network');
            Route::post('/portal/contractor/network/invite', [NetworkController::class, 'invite'])->middleware('throttle:10,1')->name('portal.contractor.network.invite');
            Route::post('/portal/contractor/network/invite-by-email', [NetworkController::class, 'inviteByEmail'])->middleware('throttle:10,1')->name('portal.contractor.network.invite-email');
            Route::post('/portal/contractor/network/{connection}/accept', [NetworkController::class, 'accept'])->name('portal.contractor.network.accept');
        });

        // CRM: Customers
        Route::get('/portal/contractor/customers', [CrmCustomerController::class, 'index'])->name('portal.contractor.customers');
        Route::get('/portal/contractor/customers/{id}', [CrmCustomerController::class, 'show'])->whereNumber('id')->name('portal.contractor.customers.show');
        Route::post('/portal/contractor/customers/{id}/notes', [CrmCustomerController::class, 'addNote'])->whereNumber('id')->middleware('throttle:30,1')->name('portal.contractor.customers.notes.store');
        Route::post('/portal/contractor/api/customers', [CrmCustomerController::class, 'store'])->middleware('throttle:30,1')->name('portal.contractor.customers.store');

        // CRM: Leads
        Route::get('/portal/contractor/leads', [CrmLeadController::class, 'index'])->name('portal.contractor.leads');
        Route::post('/portal/contractor/api/leads', [CrmLeadController::class, 'store'])->middleware('throttle:30,1')->name('portal.contractor.leads.store');
        Route::patch('/portal/contractor/api/leads/{lead}/stage', [CrmLeadController::class, 'updateStage'])->middleware('throttle:60,1')->name('portal.contractor.leads.stage');

        // CRM: Quotes
        Route::get('/portal/contractor/quotes', [CrmQuoteController::class, 'index'])->name('portal.contractor.quotes');
        Route::get('/portal/contractor/quotes/{id}', [CrmQuoteController::class, 'show'])->whereNumber('id')->name('portal.contractor.quotes.show');
        Route::post('/portal/contractor/api/quotes', [CrmQuoteController::class, 'store'])->middleware('throttle:30,1')->name('portal.contractor.quotes.store');

        // CRM: Tasks
        Route::get('/portal/contractor/tasks', [CrmTaskController::class, 'index'])->name('portal.contractor.tasks');
        Route::post('/portal/contractor/api/tasks', [CrmTaskController::class, 'store'])->middleware('throttle:30,1')->name('portal.contractor.tasks.store');
        Route::patch('/portal/contractor/api/tasks/{id}/complete', [CrmTaskController::class, 'complete'])->whereNumber('id')->name('portal.contractor.tasks.complete');
        Route::patch('/portal/contractor/api/tasks/{id}/snooze', [CrmTaskController::class, 'snooze'])->whereNumber('id')->name('portal.contractor.tasks.snooze');

        // CRM: Payments
        Route::get('/portal/contractor/payments', [PaymentsController::class, 'index'])->name('portal.contractor.payments');
        Route::get('/portal/contractor/payments/stripe/return', [PaymentsController::class, 'stripeReturn'])->middleware('throttle:10,1')->name('portal.contractor.payments.stripe.return');
        Route::post('/portal/contractor/api/payments/manual', [PaymentsController::class, 'recordManualPayment'])->middleware('throttle:30,1')->name('portal.contractor.payments.manual');

        // CRM: Client invites (gated: unverified contractors cannot recruit clients).
        Route::middleware('contractor.verified')->group(function (): void {
            Route::get('/portal/contractor/invites', [InvitesController::class, 'index'])->name('portal.contractor.invites');
            Route::post('/portal/contractor/api/invites', [InvitesController::class, 'store'])->middleware('throttle:30,1')->name('portal.contractor.invites.store');
        });

        // AI Assistant
        Route::post('/portal/contractor/api/assistant/query', [AssistantController::class, 'query'])->middleware('throttle:60,1')->name('portal.contractor.assistant.query');
        Route::get('/portal/contractor/api/assistant/suggestions', [AssistantController::class, 'suggestions'])->name('portal.contractor.assistant.suggestions');
        Route::get('/portal/contractor/api/assistant/summary', [AssistantController::class, 'summary'])->name('portal.contractor.assistant.summary');

        // One Reports page: the one in the menu.
        Route::permanentRedirect('/portal/contractor/reports', '/portal/contractor/analytics');

        // Quick Schedule Wizard
        Route::get('/portal/contractor/quick-schedule', [QuickBookingController::class, 'index'])->name('portal.contractor.quick-schedule');
        Route::post('/portal/contractor/api/quick-schedule', [QuickBookingController::class, 'store'])->middleware('throttle:30,1')->name('portal.contractor.quick-schedule.store');
        Route::post('/portal/contractor/api/quick-schedule/estimate', [QuickBookingController::class, 'estimate'])->middleware('throttle:60,1')->name('portal.contractor.quick-schedule.estimate');

        // Identity verification, own side
        Route::get('/portal/contractor/verification', [VerificationController::class, 'index'])->name('portal.contractor.verification');
        Route::post('/portal/contractor/api/verification/upload', [VerificationController::class, 'upload'])->middleware('throttle:20,10')->name('portal.contractor.verification.upload');
        Route::get('/portal/contractor/api/verification/{document}/file', [VerificationController::class, 'preview'])->name('portal.contractor.verification.file');
        Route::delete('/portal/contractor/api/verification/{document}', [VerificationController::class, 'destroy'])->name('portal.contractor.verification.destroy');

        // Profile-completeness projection (dashboard stepper + AI nudge target)
        Route::get('/portal/api/profile-completeness', [ProfileCompletenessController::class, 'show'])->name('portal.profile-completeness');
        Route::post('/portal/api/profile-completeness/update', ProfileQuickUpdateController::class)->middleware('throttle:30,1')->name('portal.profile-completeness.update');

        // Public Profile Editor
        Route::get('/portal/contractor/public-profile', [PublicProfileController::class, 'edit'])->name('portal.contractor.public-profile');
        Route::post('/portal/contractor/api/public-profile', [PublicProfileController::class, 'update'])->middleware('throttle:30,1')->name('portal.contractor.public-profile.update');
    });

    // Portal notifications (session-authed JSON for NotificationsBell)
    Route::get('/portal/api/notifications', [NotificationController::class, 'index'])
        ->name('portal.api.notifications');

    // The client portal
    Route::middleware(['client'])->group(function (): void {
        Route::get('/portal/client', [PortalController::class, 'clientDashboard'])->name('portal.client');
        Route::get('/portal/client/appointments', [PortalController::class, 'clientAppointments'])->name('portal.client.appointments');
        Route::get('/portal/client/appointments/{id}', [PortalController::class, 'clientAppointmentDetail'])->name('portal.client.appointments.show');
        Route::post('/portal/client/appointments/{id}/send', [AppointmentsController::class, 'sendMessage'])->middleware('throttle:30,1')->name('portal.client.appointments.send');

        // Client portal v2 lives under its own namespace so legacy routes stay untouched.
        Route::post('/portal/client/appointments/{id}/cancel', [AppointmentsController::class, 'cancel'])->middleware('throttle:10,1')->name('portal.client.appointments.cancel');
        Route::post('/portal/client/appointments/{id}/address', [AppointmentsController::class, 'giveAddress'])->middleware('throttle:10,1')->name('portal.client.appointments.address');
        Route::post('/portal/client/appointments/{id}/rate', [AppointmentsController::class, 'rate'])->middleware('throttle:10,1')->name('portal.client.appointments.rate');

        Route::get('/portal/client/messages/{chatId?}', [ChatController::class, 'messagesPage'])
            ->whereNumber('chatId')
            ->name('portal.client.messages');

        Route::get('/portal/client/invoices', [App\Http\Controllers\Web\Client\InvoicesController::class, 'index'])->name('portal.client.invoices');
        Route::get('/portal/client/invoices/{invoice}', [App\Http\Controllers\Web\Client\InvoicesController::class, 'show'])->name('portal.client.invoices.show');
        Route::get('/portal/client/invoices/{invoice}/pdf', [App\Http\Controllers\Web\Client\InvoicesController::class, 'pdf'])->name('portal.client.invoices.pdf');

        Route::get('/portal/client/reviews', [App\Http\Controllers\Web\Client\ReviewsController::class, 'index'])->name('portal.client.reviews');
        Route::post('/portal/client/reviews', [App\Http\Controllers\Web\Client\ReviewsController::class, 'store'])->middleware('throttle:10,1')->name('portal.client.reviews.store');

        // Client account manager (mirror of the contractor's /portal/account, but client-shaped)
        Route::get('/portal/client/account', [AccountController::class, 'index'])->name('portal.client.account');
        Route::get('/portal/client/api/addresses', [AddressController::class, 'index'])->name('portal.client.addresses.index');
        Route::post('/portal/client/api/addresses/{address}', [AddressController::class, 'update'])->name('portal.client.addresses.update');
        Route::delete('/portal/client/api/addresses/{address}', [AddressController::class, 'destroy'])->name('portal.client.addresses.destroy');

        Route::get('/portal/client/favorites', [FavoritesController::class, 'index'])->name('portal.client.favorites');
        Route::post('/portal/client/favorites', [FavoritesController::class, 'store'])->name('portal.client.favorites.store');
        Route::delete('/portal/client/favorites/{companyId}', [FavoritesController::class, 'destroy'])->whereNumber('companyId')->name('portal.client.favorites.destroy');

        Route::get('/portal/client/notifications', [NotificationsController::class, 'index'])->name('portal.client.notifications');
        Route::post('/portal/client/notifications/{id}/read', [NotificationsController::class, 'markRead'])->name('portal.client.notifications.read');
        Route::post('/portal/client/notifications/read-all', [NotificationsController::class, 'markAllRead'])->name('portal.client.notifications.read-all');

        // CRM: Client quotes
        Route::get('/portal/client/quotes', [QuotesController::class, 'index'])->name('portal.client.quotes');
        Route::get('/portal/client/quotes/{id}', [QuotesController::class, 'show'])->whereNumber('id')->name('portal.client.quotes.show');
        Route::post('/portal/client/quotes/{id}/approve', [QuotesController::class, 'approve'])->whereNumber('id')->middleware('throttle:10,1')->name('portal.client.quotes.approve');
        Route::post('/portal/client/quotes/{id}/decline', [QuotesController::class, 'decline'])->whereNumber('id')->middleware('throttle:10,1')->name('portal.client.quotes.decline');

        // CRM: Client activity
        Route::get('/portal/client/activity', [ActivityController::class, 'index'])->name('portal.client.activity');

        // CRM: Client referrals
        Route::get('/portal/client/referrals', [App\Http\Controllers\Web\Client\ReferralsController::class, 'index'])->name('portal.client.referrals');

        // Chat: only clients start AI chats. Optional id path so
        // /portal/chat/{id} deep-links straight into that thread.
        Route::get('/portal/chat/{chatId?}', [ChatPortalController::class, 'index'])
            ->whereNumber('chatId')
            ->name('portal.chat');
        Route::get('/portal/chat/list', [ChatPortalController::class, 'getChatList'])->name('portal.chat.list');
        Route::get('/portal/chat/{chatId}/messages', [ChatPortalMessagesController::class, 'getMessages'])->name('portal.chat.messages');
        Route::post('/portal/chat/{chatId}/send', [ChatPortalMessagesController::class, 'sendMessage'])->name('portal.chat.send');
        // Session-authed SSE stream for v2 client chat, the same controller as the
        // /api/chats/{chatId}/stream sanctum route, but reachable from the web
        // portal cookie session so the new client UI can stream AI tokens live.
        Route::post('/portal/chat/{chatId}/stream', [StreamingChatController::class, 'streamPortalChat'])->name('portal.chat.stream');
        Route::get('/portal/chat/personalized-prompts', [ChatPortalController::class, 'getPersonalizedPrompts'])->name('portal.chat.prompts');
        Route::get('/portal/chat/autocomplete', [ChatPortalController::class, 'autocomplete'])->name('portal.chat.autocomplete');
        // Mark every chat_message_received notification on this thread as
        // read for the current user. Called when the user opens a thread.
        Route::post('/portal/chat/{chatId}/read', [ChatPortalController::class, 'markRead'])
            ->whereNumber('chatId')
            ->name('portal.chat.read');
        // Lightweight unread poll for the toast popup + badge counter.
        Route::get('/portal/chat/unread', [ChatPortalController::class, 'unread'])
            ->name('portal.chat.unread');
    });

    // Project gamification endpoints

    // Gamification endpoints

    // The owner of an Estimate API account: the account, its keys and billing, in the account's language.
    Route::middleware(SpeakTheAccountsLanguage::class)->group(static function (): void {
        Route::get('/portal/developer', [DashboardController::class, 'show'])->name('portal.developer');
        Route::get('/portal/developer/signup', [SignupController::class, 'show'])->name('portal.developer.signup');
        Route::get('/portal/developer/submissions', [ProgramController::class, 'submissions'])->name('portal.developer.submissions');
        Route::get('/portal/developer/sandbox', [ProgramController::class, 'sandbox'])->name('portal.developer.sandbox');
        Route::post('/portal/api/developer/sandbox', [ProgramController::class, 'provision'])->middleware(['throttle:5,1', 'password.confirm']);
        Route::get('/portal/developer/payouts', [PayoutsController::class, 'show'])->name('portal.developer.payouts');
        Route::post('/portal/api/developer/payouts/connect', [PayoutsController::class, 'connect'])->middleware(['throttle:5,1', 'password.confirm']);
        Route::get('/portal/developer/payouts/{payout}/statement', [PayoutsController::class, 'statement'])->whereNumber('payout');
        Route::get('/portal/developer/apps', [AppsController::class, 'show'])->name('portal.developer.apps');
        Route::post('/portal/api/developer/apps', [AppsController::class, 'store'])->middleware(['throttle:10,1', 'password.confirm']);
        Route::post('/portal/api/developer/signup', [SignupController::class, 'store'])->middleware('throttle:5,1')->name('portal.developer.signup.store');
        // The API Terms and the Data Processing Agreement: no password step, as the signup has none.
        Route::get('/portal/api/developer/legal/current', [LegalController::class, 'current'])->middleware('throttle:60,1')->name('portal.developer.legal.current');
        Route::post('/portal/api/developer/legal/accept', [LegalController::class, 'accept'])->middleware('throttle:10,1')->name('portal.developer.legal.accept');
        Route::get('/portal/developer/keys', [KeysController::class, 'show'])->name('portal.developer.keys');
        Route::post('/portal/developer/keys', [KeysController::class, 'store'])->middleware(['throttle:10,1', 'password.confirm'])->name('portal.developer.keys.store');
        Route::put('/portal/developer/keys/auto-pause', [KeysController::class, 'autoPause'])->middleware(['throttle:10,1', 'password.confirm'])->name('portal.developer.keys.auto-pause');
        Route::patch('/portal/developer/keys/{key}', [KeysController::class, 'update'])->middleware(['throttle:10,1', 'password.confirm'])->name('portal.developer.keys.update');
        Route::post('/portal/developer/keys/{key}/rotate', [KeysController::class, 'rotate'])->middleware(['throttle:10,1', 'password.confirm'])->name('portal.developer.keys.rotate');
        Route::post('/portal/developer/keys/{key}/revoke', [KeysController::class, 'revoke'])->middleware(['throttle:10,1', 'password.confirm'])->name('portal.developer.keys.revoke');
        Route::post('/portal/developer/keys/{key}/pause', [KeysController::class, 'pause'])->middleware(['throttle:10,1', 'password.confirm'])->name('portal.developer.keys.pause');
        Route::post('/portal/developer/keys/{key}/resume', [KeysController::class, 'resume'])->middleware(['throttle:10,1', 'password.confirm'])->name('portal.developer.keys.resume');
        Route::get('/portal/developer/usage', [UsageController::class, 'show'])->name('portal.developer.usage');
        Route::get('/portal/api/developer/usage', [UsageController::class, 'data'])->middleware('throttle:60,1')->name('portal.developer.usage.data');
        Route::get('/portal/api/developer/usage/export', [UsageController::class, 'export'])->middleware('throttle:20,1')->name('portal.developer.usage.export');
        Route::get('/portal/developer/logs', [LogsController::class, 'show'])->name('portal.developer.logs');
        Route::get('/portal/api/developer/logs', [LogsController::class, 'index'])->middleware('throttle:60,1')->name('portal.developer.logs.index');
        Route::get('/portal/api/developer/logs/{requestId}', [LogsController::class, 'detail'])->middleware('throttle:60,1')->name('portal.developer.logs.detail');
        Route::get('/portal/developer/billing', [BillingController::class, 'show'])->name('portal.developer.billing');
        Route::put('/portal/api/developer/billing/profile', [BillingPurchaseController::class, 'profile'])->middleware(['throttle:20,1', 'password.confirm'])->name('portal.developer.billing.profile');
        Route::post('/portal/api/developer/billing/checkout', [BillingPurchaseController::class, 'checkout'])->middleware(['throttle:10,1', 'password.confirm'])->name('portal.developer.billing.checkout');
        Route::post('/portal/api/developer/billing/card', [BillingPurchaseController::class, 'card'])->middleware(['throttle:10,1', 'password.confirm'])->name('portal.developer.billing.card');
        Route::post('/portal/api/developer/billing/invoices', [BillingPurchaseController::class, 'invoices'])->middleware(['throttle:10,1', 'password.confirm'])->name('portal.developer.billing.invoices');
        Route::get('/portal/api/developer/tasks', [BillingController::class, 'tasks'])->middleware('throttle:60,1')->name('portal.developer.tasks');
        Route::put('/portal/api/developer/task-rates', [BillingController::class, 'upsert'])->middleware(['throttle:20,1', 'password.confirm'])->name('portal.developer.task-rates.upsert');
        Route::delete('/portal/api/developer/task-rates/{environment}/{task}', [BillingController::class, 'destroy'])->middleware(['throttle:20,1', 'password.confirm'])->name('portal.developer.task-rates.destroy');
        Route::get('/portal/developer/retention', [RetentionController::class, 'show'])->name('portal.developer.retention');
        Route::patch('/portal/api/developer/retention', [RetentionController::class, 'update'])->middleware(['throttle:10,1', 'password.confirm'])->name('portal.developer.retention.update');
        Route::delete('/portal/api/developer/estimates/{id}', [RetentionController::class, 'destroyEstimate'])->middleware(['throttle:20,1', 'password.confirm'])->name('portal.developer.estimates.destroy');
        Route::get('/portal/developer/playground', [PlaygroundController::class, 'show'])->name('portal.developer.playground');
        Route::post('/portal/api/developer/playground', [PlaygroundController::class, 'send'])->middleware('throttle:30,1')->name('portal.developer.playground.send');

        Route::get('/portal/developer/webhooks', [DeveloperWebhooksController::class, 'show'])->name('portal.developer.webhooks');
        Route::post('/portal/api/developer/webhooks', [DeveloperWebhooksController::class, 'store'])->middleware(['throttle:10,1', 'password.confirm'])->name('portal.developer.webhooks.store');
        Route::patch('/portal/api/developer/webhooks/{endpoint}', [DeveloperWebhooksController::class, 'update'])->middleware(['throttle:20,1', 'password.confirm'])->name('portal.developer.webhooks.update');
        Route::delete('/portal/api/developer/webhooks/{endpoint}', [DeveloperWebhooksController::class, 'destroy'])->middleware(['throttle:10,1', 'password.confirm'])->name('portal.developer.webhooks.destroy');
        Route::post('/portal/api/developer/webhooks/{endpoint}/rotate', [DeveloperWebhooksController::class, 'rotate'])->middleware(['throttle:10,1', 'password.confirm'])->name('portal.developer.webhooks.rotate');
        Route::post('/portal/api/developer/webhooks/{endpoint}/test', [DeveloperWebhooksController::class, 'test'])->middleware(['throttle:10,1', 'password.confirm'])->name('portal.developer.webhooks.test');
        Route::get('/portal/api/developer/webhooks/events/{event}', [DeveloperWebhooksController::class, 'event'])->middleware('throttle:60,1')->name('portal.developer.webhooks.event');
        Route::post('/portal/api/developer/events/{event}/redeliver', [DeveloperWebhooksController::class, 'redeliver'])->middleware(['throttle:10,1', 'password.confirm'])->name('portal.developer.events.redeliver');
        // The Records add-on: a full copy and a full erasure, both behind the password.
        Route::get('/portal/api/developer/records/export', [DeveloperRecordsController::class, 'export'])->middleware(['throttle:10,1', 'password.confirm'])->name('portal.developer.records.export');
        Route::delete('/portal/api/developer/records', [DeveloperRecordsController::class, 'destroy'])->middleware(['throttle:10,1', 'password.confirm'])->name('portal.developer.records.destroy');
    });

    // Account Manager
    Route::get('/portal/account', [PortalAccountController::class, 'accountManager'])->name('portal.account');
    Route::post('/portal/account/update', [PortalAccountController::class, 'updateAccount'])->name('portal.account.update');
    Route::post('/portal/account/password', [PortalAccountController::class, 'updatePassword'])->name('portal.account.password');
    Route::put('/portal/account/notifications', [NotificationSettingsController::class, 'update'])->middleware('throttle:20,1')->name('portal.account.notifications');
    Route::post('/portal/account/company', [CompanyController::class, 'complete'])->name('portal.account.company.save');
    Route::post('/portal/account/company/logo', [CompanyLogoController::class, 'store'])->name('portal.account.company.logo');
    Route::delete('/portal/account/company/logo', [CompanyLogoController::class, 'destroy'])->name('portal.account.company.logo.delete');
    Route::post('/portal/account/skills', [PortalAccountController::class, 'upsertSkill'])->name('portal.account.skills.upsert');
    Route::delete('/portal/account/skills/{id}', [PortalAccountController::class, 'deleteSkill'])->name('portal.account.skills.delete');
    Route::post('/portal/account/equipment', [PortalAccountController::class, 'upsertEquipment'])->name('portal.account.equipment.upsert');
    Route::delete('/portal/account/equipment/{id}', [PortalAccountController::class, 'deleteEquipment'])->name('portal.account.equipment.delete');

    // Support Portal (both clients and contractors)
    Route::get('/portal/support', [PortalSupportController::class, 'portalSupport'])->name('portal.support');

    // Support API routes for web portal (using session auth)
    Route::prefix('portal/api/support')->group(function (): void {
        Route::get('/', [PortalSupportController::class, 'supportTickets'])->name('portal.support.index');
        Route::post('/', [PortalSupportController::class, 'createSupportTicket'])->name('portal.support.store');
        Route::get('/{id}', [PortalSupportController::class, 'showSupportTicket'])->name('portal.support.show');
        Route::post('/{id}/reply', [PortalSupportController::class, 'replySupportTicket'])->name('portal.support.reply');
        Route::post('/{id}/close', [PortalSupportController::class, 'closeSupportTicket'])->name('portal.support.close');
        Route::post('/{id}/cancel', [PortalSupportController::class, 'cancelSupportTicket'])->name('portal.support.cancel');
    });
});
