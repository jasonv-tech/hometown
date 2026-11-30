<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\V2\ActivityController;
use App\Http\Controllers\Admin\V2\AdminController;
use App\Http\Controllers\Admin\V2\AiHealthController;
use App\Http\Controllers\Admin\V2\AnalyticsController;
use App\Http\Controllers\Admin\V2\AppointmentController;
use App\Http\Controllers\Admin\V2\AvailabilityController;
use App\Http\Controllers\Admin\V2\CalendarController;
use App\Http\Controllers\Admin\V2\CallDraftController;
use App\Http\Controllers\Admin\V2\CallIntakeController;
use App\Http\Controllers\Admin\V2\ClientAddressController;
use App\Http\Controllers\Admin\V2\ContractorController;
use App\Http\Controllers\Admin\V2\ContractorFeaturesController;
use App\Http\Controllers\Admin\V2\CreditGrantController;
use App\Http\Controllers\Admin\V2\CustomerDetailController;
use App\Http\Controllers\Admin\V2\DashboardController;
use App\Http\Controllers\Admin\V2\DevelopersController;
use App\Http\Controllers\Admin\V2\EntitlementController;
use App\Http\Controllers\Admin\V2\FeedbackController;
use App\Http\Controllers\Admin\V2\GlobalSearchController;
use App\Http\Controllers\Admin\V2\GuideController;
use App\Http\Controllers\Admin\V2\HelpArticleController;
use App\Http\Controllers\Admin\V2\ListingController;
use App\Http\Controllers\Admin\V2\NotificationController;
use App\Http\Controllers\Admin\V2\OfferCutoverController;
use App\Http\Controllers\Admin\V2\OfferNoticePreviewController;
use App\Http\Controllers\Admin\V2\PendingContractorController;
use App\Http\Controllers\Admin\V2\PipelineController;
use App\Http\Controllers\Admin\V2\PlatformAnomaliesController;
use App\Http\Controllers\Admin\V2\PlatformController;
use App\Http\Controllers\Admin\V2\ProfileController;
use App\Http\Controllers\Admin\V2\RateApprovalController;
use App\Http\Controllers\Admin\V2\ReferralsController;
use App\Http\Controllers\Admin\V2\RoleController;
use App\Http\Controllers\Admin\V2\ServiceController;
use App\Http\Controllers\Admin\V2\ServiceRequestsController;
use App\Http\Controllers\Admin\V2\SettingController;
use App\Http\Controllers\Admin\V2\Store\InstallController;
use App\Http\Controllers\Admin\V2\Store\PluginController;
use App\Http\Controllers\Admin\V2\SupportController;
use App\Http\Controllers\Admin\V2\NumbersController;
use App\Http\Controllers\Admin\V2\PastDueJobsController;
use App\Http\Controllers\Admin\V2\TasksController;
use App\Http\Controllers\Admin\V2\TranslationController;
use App\Http\Controllers\Admin\V2\UserController;
use App\Http\Controllers\Admin\V2\VerificationQueueController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/** Admin V2 Routes Inertia + React admin panel. Middleware stack defined in bootstrap/app.php. */
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// Hometown in numbers, and its one-page sheet to print (Nov 2026, Jason's accelerator).
Route::get('/numbers', [NumbersController::class, 'index'])->name('numbers.index');
Route::get('/numbers/sheet', [NumbersController::class, 'sheet'])->name('numbers.sheet');

// The pros' jobs whose day passed and nobody closed: the team says which were done.
Route::prefix('/past-due-jobs')->name('past-due-jobs.')->group(function (): void {
    Route::get('/', [PastDueJobsController::class, 'index'])->name('index');
    Route::post('/bulk', [PastDueJobsController::class, 'bulk'])->name('bulk');
    Route::post('/{job}/done', [PastDueJobsController::class, 'done'])->name('done');
    Route::post('/{job}/not-done', [PastDueJobsController::class, 'notDone'])->name('not-done');
    Route::post('/{job}/undo', [PastDueJobsController::class, 'undo'])->name('undo');
});

// Call Intake
Route::prefix('calls')->name('calls.')->group(function (): void {
    Route::get('/new', [CallIntakeController::class, 'create'])->name('new');
    Route::get('/drafts', [CallIntakeController::class, 'drafts'])->name('drafts');
    Route::get('/{id}', [CallIntakeController::class, 'show'])->name('show')->whereNumber('id');
});

Route::prefix('api')->name('api.')->group(function (): void {
    Route::get('/search', GlobalSearchController::class)->middleware('throttle:120,1')->name('search');
    Route::get('/service-types', [GlobalSearchController::class, 'serviceTypes'])->middleware('throttle:120,1')->name('service-types');
    Route::get('/analytics/call-intake', [AnalyticsController::class, 'callIntakeSeries'])->middleware('throttle:60,1')->name('analytics.call-intake');

    Route::prefix('calls')->name('calls.')->group(function (): void {
        Route::post('/lookup-customer', [CallIntakeController::class, 'lookup'])->middleware('throttle:120,1')->name('lookup');
        Route::get('/search-customers', [CallIntakeController::class, 'searchCustomers'])->middleware('throttle:120,1')->name('search-customers');
        Route::post('/quote', [CallIntakeController::class, 'quote'])->middleware('throttle:60,1')->name('quote');
        Route::post('/validate-slot', [CallIntakeController::class, 'validateSlot'])->middleware('throttle:120,1')->name('validate-slot');
        Route::post('/commit', [CallIntakeController::class, 'commit'])->middleware('throttle:30,1')->name('commit');
        // Scripts + objections run client-side now (no network cost). Only
        // `ask` mode touches the LLM; 60/min is the rep's free-form budget.
        Route::post('/copilot', [CallIntakeController::class, 'copilot'])->middleware('throttle:60,1')->name('copilot');

        Route::get('/drafts', [CallDraftController::class, 'index'])->name('drafts.index');
        Route::post('/drafts', [CallDraftController::class, 'store'])->name('drafts.store');
        Route::get('/drafts/{draft}', [CallDraftController::class, 'show'])->name('drafts.show');
        Route::patch('/drafts/{draft}', [CallDraftController::class, 'update'])->name('drafts.update');
        Route::delete('/drafts/{draft}', [CallDraftController::class, 'destroy'])->name('drafts.destroy');
        Route::post('/drafts/{draft}/claim', [CallDraftController::class, 'claim'])->name('drafts.claim');
    });
});

// Operations
Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
Route::get('/appointments/{appointment}', [AppointmentController::class, 'show'])->name('appointments.show');
Route::post('/appointments/{appointment}/transition', [AppointmentController::class, 'transition'])->name('appointments.transition');
Route::post('/appointments/{appointment}/assign-contractor', [AppointmentController::class, 'assignContractor'])->name('appointments.assign-contractor');
Route::post('/appointments/{appointment}/chat', [AppointmentController::class, 'postClientChatMessage'])->name('appointments.chat-message');

Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar');
Route::get('/contractor-calendar', [CalendarController::class, 'contractor'])->name('contractor-calendar');
Route::get('/contractor-availability', [CalendarController::class, 'availability'])->name('contractor-availability');

Route::post('/availability', [AvailabilityController::class, 'store'])->name('availability.store');
Route::put('/availability/{availability}', [AvailabilityController::class, 'update'])->name('availability.update');
Route::delete('/availability/{availability}', [AvailabilityController::class, 'destroy'])->name('availability.destroy');

Route::get('/support', [SupportController::class, 'index'])->name('support.index');
Route::get('/support/{ticket}', [SupportController::class, 'show'])->name('support.show');
Route::post('/support/{ticket}/reply', [SupportController::class, 'reply'])->name('support.reply');
Route::post('/support/{ticket}/resolve', [SupportController::class, 'resolve'])->name('support.resolve');
Route::post('/support/{ticket}/close', [SupportController::class, 'close'])->name('support.close');

Route::get('/feedback', [FeedbackController::class, 'index'])->name('feedback.index');
Route::patch('/feedback/{feedback}', [FeedbackController::class, 'update'])->name('feedback.update');
Route::get('/feedback/{feedback}/screenshot', [FeedbackController::class, 'screenshot'])->name('feedback.screenshot');

// Network
Route::get('/contractors', [ContractorController::class, 'index'])->name('contractors.index');
Route::get('/contractors/new', [ContractorFeaturesController::class, 'create'])->middleware('permission:contractors.approve')->name('contractors.create');
Route::post('/contractors', [ContractorFeaturesController::class, 'store'])->middleware('permission:contractors.approve')->name('contractors.store');
Route::get('/contractors/{contractor}', [ContractorController::class, 'show'])->name('contractors.show');
Route::post('/contractors/{contractor}/features', [ContractorFeaturesController::class, 'switch'])->middleware('permission:billing.entitlements.manage')->name('contractors.features');
Route::post('/contractors/{contractor}/plan', [ContractorFeaturesController::class, 'plan'])->middleware('permission:billing.entitlements.manage')->name('contractors.plan');
Route::post('/contractors/{contractor}/toggle-active', [ContractorController::class, 'toggleActive'])->middleware('permission:contractors.suspend')->name('contractors.toggle-active');
Route::post('/contractors/{contractor}/keep-free', [ContractorController::class, 'keepFree'])->middleware('permission:contractors.suspend')->name('contractors.keep-free');
Route::delete('/contractors/{contractor}/keep-free', [ContractorController::class, 'stopKeepingFree'])->middleware('permission:contractors.suspend')->name('contractors.stop-keeping-free');

Route::get('/pending-contractors', [PendingContractorController::class, 'index'])->middleware('permission:contractors.approve')->name('pending-contractors.index');
Route::get('/pending-contractors/{contractor}', [PendingContractorController::class, 'show'])->middleware('permission:contractors.approve')->name('pending-contractors.show');
Route::post('/pending-contractors/{contractor}/approve', [PendingContractorController::class, 'approve'])->middleware('permission:contractors.approve')->name('pending-contractors.approve');
Route::post('/pending-contractors/{contractor}/reject', [PendingContractorController::class, 'reject'])->middleware('permission:contractors.approve')->name('pending-contractors.reject');
Route::post('/pending-contractors/{contractor}/remind', [PendingContractorController::class, 'remind'])->middleware('permission:contractors.approve')->name('pending-contractors.remind');

// Identity verification queue, only contractors.approve can act on KYC docs. Researched rates waiting for a human who
// knows the trade. Candidates never reach a quote until approved, so this queue is the safety gate for the whole
// research layer, see RateApprovalController.
Route::get('/rates', [RateApprovalController::class, 'index'])->middleware('permission:rates.approve')->name('rates.index');
Route::post('/rates/{rate}/approve', [RateApprovalController::class, 'approve'])->middleware('permission:rates.approve')->name('rates.approve');
Route::post('/rates/{rate}/reject', [RateApprovalController::class, 'reject'])->middleware('permission:rates.approve')->name('rates.reject');

Route::get('/verifications', [VerificationQueueController::class, 'index'])->middleware('permission:contractors.approve')->name('verifications.index');
Route::get('/verifications/profile-changes', [VerificationQueueController::class, 'profileChanges'])->middleware('permission:contractors.approve')->name('verifications.profile-changes');
Route::post('/verifications/profile-changes/{changeRequest}/approve', [VerificationQueueController::class, 'approveProfileChange'])->middleware('permission:contractors.approve')->name('verifications.profile-changes.approve');
Route::post('/verifications/profile-changes/{changeRequest}/reject', [VerificationQueueController::class, 'rejectProfileChange'])->middleware('permission:contractors.approve')->name('verifications.profile-changes.reject');
Route::get('/verifications/{contractor}', [VerificationQueueController::class, 'show'])->middleware('permission:contractors.approve')->name('verifications.show');
Route::get('/verifications/{contractor}/documents/{document}', [VerificationQueueController::class, 'document'])->middleware('permission:contractors.approve')->name('verifications.document');
Route::post('/verifications/{contractor}/approve', [VerificationQueueController::class, 'approve'])->middleware('permission:contractors.approve')->name('verifications.approve');
Route::post('/verifications/{contractor}/reject', [VerificationQueueController::class, 'reject'])->middleware('permission:contractors.approve')->name('verifications.reject');
Route::post('/verifications/{contractor}/upload', [VerificationQueueController::class, 'uploadForContractor'])->middleware('permission:contractors.approve')->name('verifications.upload');
Route::post('/verifications/{contractor}/notes', [VerificationQueueController::class, 'updateAdminNotes'])->middleware('permission:contractors.approve')->name('verifications.notes');

// Help center CMS
Route::prefix('help')->name('help.')->group(function (): void {
    Route::get('/', [HelpArticleController::class, 'index'])->name('index');
    Route::get('/new', [HelpArticleController::class, 'create'])->name('create');
    Route::post('/', [HelpArticleController::class, 'store'])->name('store');
    Route::get('/{article}/edit', [HelpArticleController::class, 'edit'])->name('edit');
    Route::put('/{article}', [HelpArticleController::class, 'update'])->name('update');
    Route::delete('/{article}', [HelpArticleController::class, 'destroy'])->name('destroy');
});

Route::get('/listings', [ListingController::class, 'index'])->name('listings.index');
Route::get('/listings/create', [ListingController::class, 'create'])->name('listings.create');
Route::post('/listings', [ListingController::class, 'store'])->name('listings.store');
Route::get('/listings/{listing}', [ListingController::class, 'show'])->name('listings.show');
Route::get('/listings/{listing}/edit', [ListingController::class, 'edit'])->name('listings.edit');
Route::put('/listings/{listing}', [ListingController::class, 'update'])->name('listings.update');
Route::delete('/listings/{listing}', [ListingController::class, 'destroy'])->middleware('permission:listings.delete')->name('listings.destroy');

Route::get('/users', [UserController::class, 'index'])->name('users.index');
Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');

Route::get('/client-addresses', [ClientAddressController::class, 'index'])->name('client-addresses.index');

// Platform, admin only (gated by permission middleware) Sales reps and other limited roles must NEVER reach these. They
// were open to any isAdmin() user before today; the permission middleware closes the gap. Super admins bypass the check
// inside CheckPermission.
Route::get('/admins', [AdminController::class, 'index'])->middleware('permission:admins.view')->name('admins.index');
Route::get('/admins/create', [AdminController::class, 'create'])->middleware('permission:admins.create')->name('admins.create');
Route::post('/admins', [AdminController::class, 'store'])->middleware('permission:admins.create')->name('admins.store');
Route::get('/admins/{admin}/edit', [AdminController::class, 'edit'])->middleware('permission:admins.edit')->name('admins.edit');
Route::put('/admins/{admin}', [AdminController::class, 'update'])->middleware('permission:admins.edit')->name('admins.update');
Route::delete('/admins/{admin}', [AdminController::class, 'destroy'])->middleware('permission:admins.delete')->name('admins.destroy');

Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:permissions.manage')->name('roles.index');
Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
Route::get('/activities', [ActivityController::class, 'index'])->name('activities.index');

Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');

Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

Route::get('/settings', [SettingController::class, 'index'])->middleware('permission:system.settings')->name('settings.index');
Route::get('/guide', [GuideController::class, 'index'])->name('guide.index');

// Admin CRM 360
Route::get('/customers/{user}', [CustomerDetailController::class, 'show'])->name('customer.detail');
Route::get('/pipeline', [PipelineController::class, 'index'])->name('pipeline');
Route::get('/tasks', [TasksController::class, 'index'])->name('tasks');
Route::get('/ai-health', [AiHealthController::class, 'index'])->name('ai-health');
// The three emails before the giveaway ends, as a pro will read them.
Route::get('/offer-notices', [OfferNoticePreviewController::class, 'index'])->name('offer-notices.index');
Route::get('/offer-notices/cutover', [OfferCutoverController::class, 'index'])->middleware('permission:giveaway.view')->name('offer-notices.cutover');
Route::get('/offer-notices/cutover.csv', [OfferCutoverController::class, 'csv'])->middleware('permission:giveaway.view')->name('offer-notices.cutover.csv');
Route::controller(OfferNoticePreviewController::class)->prefix('/offer-notices/{stage}')
    ->whereIn('stage', ['14d', '3d', '0d'])->name('offer-notices.')->group(function (): void {
        Route::get('/', 'show')->name('preview');
        Route::get('/html', 'html')->name('html');
        Route::post('/sample', 'sample')->middleware('throttle:5,1')->name('sample');
    });

// CRM (Phase A)

Route::prefix('crm')->name('crm.')->group(function (): void {

    // One deals board, at /dashboard/v2/pipeline, whichever address was used.
    Route::get('/pipeline', fn (Request $request): RedirectResponse => redirect()->to('/dashboard/v2/pipeline'.(($request->getQueryString() ?? '') !== '' ? '?'.$request->getQueryString() : '')))->name('pipeline.index');

    // Payments (Phase C) Money into a pro's books, as marking an invoice paid is: the same permission.

    // Invites (Phase D)

    // Quick Booking (Phase D)

    // Photos (Phase D)

    // Expenses (Phase D)

    // Stripe Connect (Phase C)
    Route::prefix('stripe')->name('stripe.')->middleware('permission:crm.stripe.manage')->group(function (): void {});

    // Automations (Phase F)

    // Campaigns (Phase F)

    // Team Members (Phase G)

    // Reports (Phase G)
    Route::prefix('reports')->name('reports.')->group(function (): void {});

    // Moderation (Social Phase 1)
    Route::prefix('moderation')->name('moderation.')->middleware('permission:moderation.manage')->group(function (): void {});
});

// The store: plugins, who turned them on, the team's grants and the cards' texts (E4).
Route::middleware('permission:store.manage')->prefix('/store')->name('store.')->group(function (): void {
    Route::get('/', [PluginController::class, 'index'])->name('index');
    Route::patch('/plugins/{plugin}', [PluginController::class, 'update'])->name('plugins.update');
    Route::get('/plugins/{plugin}/installs', [InstallController::class, 'index'])->whereNumber('plugin')->name('plugins.installs');
});
Route::post('/store/entitlements', [EntitlementController::class, 'grant'])->middleware('permission:billing.entitlements.manage')->name('store.entitlements.grant');
Route::delete('/store/entitlements', [EntitlementController::class, 'revoke'])->middleware('permission:billing.entitlements.manage')->name('store.entitlements.revoke');
Route::post('/store/credits', CreditGrantController::class)->middleware('permission:billing.credits.manage')->name('store.credits.grant');
Route::post('/store/translations', [TranslationController::class, 'import'])->middleware('permission:translations.manage')->name('store.translations.import');

// The developer program: accounts, their share and the submissions to review (E4 B13).
Route::middleware('permission:developers.manage')->prefix('/developers')->name('developers.')->group(function (): void {
    Route::get('/', [DevelopersController::class, 'index'])->name('index');
    Route::patch('/{developer}', [DevelopersController::class, 'update'])->name('update');
    Route::post('/submissions/{submission}/review', [DevelopersController::class, 'review'])->name('submissions.review');
});

// Services pros asked for: rates.approve, two-factor and a fresh password (E4 B15).
Route::middleware(['permission:rates.approve', 'two-factor.role:rates.approve'])->prefix('/service-requests')->name('service-requests.')->group(function (): void {
    Route::get('/', [ServiceRequestsController::class, 'index'])->name('index');
    Route::post('/{serviceRequest}/approve', [ServiceRequestsController::class, 'approve'])->middleware('password.confirm')->name('approve');
    Route::post('/{serviceRequest}/reject', [ServiceRequestsController::class, 'reject'])->middleware('password.confirm')->name('reject');
});
Route::get('/referrals', [ReferralsController::class, 'index'])->middleware('permission:referrals.view')->name('referrals.index');

// The Estimate API: tenants, their credits and what their calls cost (E2).
Route::middleware('permission:platform.manage')->prefix('/platform')->name('platform.')->group(function (): void {
    Route::get('/', [PlatformController::class, 'index'])->name('index');
    Route::get('/anomalies', [PlatformAnomaliesController::class, 'index'])->name('anomalies');
    Route::post('/tenants/{tenant}/status', [PlatformController::class, 'status'])->name('tenants.status');
    Route::post('/tenants/{tenant}/grant', [PlatformController::class, 'grant'])->name('tenants.grant');
});
