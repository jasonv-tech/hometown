<?php

declare(strict_types=1);

use App\Http\Controllers\AccountDeletionController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\ChatAttachmentController;
use App\Http\Controllers\CspReportController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\Web\EmailUnsubscribeController;
use App\Http\Controllers\Web\NewsEmailStopController;
use App\Http\Controllers\Web\GoogleBusinessCallbackController;
use App\Http\Controllers\Web\GoogleCalendarController;
use App\Http\Controllers\Web\HelpAskController;
use App\Http\Controllers\Web\HelpController;
use App\Http\Controllers\Web\HostMoveController;
use App\Http\Controllers\Web\IcsCalendarController;
use App\Http\Controllers\Web\InviteLandingController;
use App\Http\Controllers\Web\InvoicePdfLinkController;
use App\Http\Controllers\Web\Legal\LegalDocumentController;
use App\Http\Controllers\Web\PortalController;
use App\Http\Controllers\Web\Public\BookingProfileController;
use App\Http\Controllers\Web\Public\DevelopersLandingController;
use App\Http\Controllers\Web\Public\RequestsLandingController;
use App\Http\Controllers\Web\Public\PluginRequestsController;
use App\Http\Controllers\Web\Public\HubInviteController;
use App\Http\Controllers\Web\Public\StoreLandingController;
use App\Http\Controllers\Web\QuoteHubController;
use App\Http\Controllers\Web\SplashController;
use App\Http\Controllers\Web\WebAuthController;
use App\Http\Controllers\Web\WebEmailVerificationController;
use App\Models\Specialty;
use App\Models\SpecialtySubtype;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Spatie\Honeypot\ProtectAgainstSpam;

// Web Platform Routes
// The unsubscribe link of campaign emails: GET asks, POST unsubscribes (the
// page's button and RFC 8058 one-click from the mail client).
Route::get('/email/unsubscribe/{token}', [EmailUnsubscribeController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('email.unsubscribe');
Route::post('/email/unsubscribe/{token}', [EmailUnsubscribeController::class, 'confirm'])
    ->middleware('throttle:30,1')
    ->name('email.unsubscribe.confirm');
// The same for the news Hometown sends its pros (the launch letter and the welcome email).
Route::get('/email/news/{token}', [NewsEmailStopController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('email.news.stop');
Route::post('/email/news/{token}', [NewsEmailStopController::class, 'confirm'])
    ->middleware('throttle:30,1')
    ->name('email.news.stop.confirm');
// The move from wfskills.com: a session from the old address arrives signed in (HostMoveController).
Route::middleware('throttle:30,1')->group(function (): void {
    Route::get('/session/arrive', [HostMoveController::class, 'arrive'])->name('host-move.arrive');
    Route::get('/session/depart', [HostMoveController::class, 'depart'])->name('host-move.depart');
    Route::get('/session/handoff/{token}', [HostMoveController::class, 'handoff'])
        ->where('token', '[A-Za-z0-9]{64}')
        ->name('host-move.handoff');
});
Route::get('/about', [SplashController::class, 'about'])->name('about');
Route::get('/how-it-works', [SplashController::class, 'howItWorks'])->name('how-it-works');
Route::get('/contact', [SplashController::class, 'contact'])->name('contact');
Route::get('/pricing', [SplashController::class, 'pricing'])->name('pricing');
Route::get('/store', StoreLandingController::class)->name('store');
Route::get('/developers', DevelopersLandingController::class)->name('public-developers');
Route::get('/requests', RequestsLandingController::class)->name('public-requests');
// The live side of the requests page: votes, new requests (approved from the team's email) and developers taking one.
Route::get('/requests/feed', [PluginRequestsController::class, 'feed'])->middleware('throttle:60,1')->name('public-requests.feed');
Route::post('/requests', [PluginRequestsController::class, 'store'])->middleware(['throttle:5,1', ProtectAgainstSpam::class])->name('public-requests.store');
Route::get('/requests/moderate/{pluginRequest}/{decision}', [PluginRequestsController::class, 'moderate'])->middleware('signed')->whereIn('decision', ['approve', 'reject'])->name('public-requests.moderate');
Route::post('/requests/{slug}/vote', [PluginRequestsController::class, 'vote'])->middleware('throttle:30,1')->where('slug', '[a-z0-9-]+')->name('public-requests.vote');
Route::post('/requests/{slug}/build', [PluginRequestsController::class, 'build'])->middleware(['throttle:5,1', ProtectAgainstSpam::class])->where('slug', '[a-z0-9-]+')->name('public-requests.build');
Route::get('/requests/{slug}', [PluginRequestsController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('public-requests.show');
Route::get('/auth/google/business/callback', GoogleBusinessCallbackController::class)->middleware('throttle:20,1')->name('google.business.callback');
// What the end of the launch giveaway means for a pro; the emails before it link here.
Route::get('/faq/plan', [SplashController::class, 'planFaq'])->name('faq.plan');
// The public wall of finished work. /work rather than /showcase: it is what
// the page is, and it is what somebody would type.
Route::get('/work', [SplashController::class, 'showcase'])->name('showcase');
Route::post('/contact', [SplashController::class, 'submitContact'])
    ->middleware(['throttle:5,1', ProtectAgainstSpam::class])
    ->name('contact.submit');
Route::get('/guide', [PortalController::class, 'platformGuide'])->name('guide');
Route::get('/portal/guide', [PortalController::class, 'platformGuide'])->name('portal.guide.public');

// Help center, public
Route::get('/help', [HelpController::class, 'index'])->name('help.index');
Route::get('/help/search', [HelpController::class, 'search'])->name('help.search');
Route::post('/help/api/ask', HelpAskController::class)->middleware('throttle:30,1')->name('help.ask');
Route::get('/help/{categorySlug}/{articleSlug}', [HelpController::class, 'show'])->name('help.article');

Route::post('/csp-report', CspReportController::class)->name('csp.report');

// Public quote hub, by token and without a session
Route::prefix('q')->middleware('throttle:30,1')->name('hub.quote.')->group(function (): void {
    Route::get('/{token}', [QuoteHubController::class, 'show'])->name('show');
    Route::post('/{token}/approve', [QuoteHubController::class, 'approve'])->name('approve');
    Route::post('/{token}/decline', [QuoteHubController::class, 'decline'])->name('decline');
});

// Public hub, by token and without a session
Route::prefix('hub')->middleware('throttle:30,1')->group(function (): void {
    // The quote lives at /q/{token}. This address served a second copy of the
    // page with its own approve and decline, which skipped the status rules.
    Route::permanentRedirect('/quote/{token}', '/q/{token}');
    Route::get('/invite/{token}', [HubInviteController::class, 'show'])->name('hub.invite.detail');
    Route::post('/invite/{token}/consume', [HubInviteController::class, 'consume'])->middleware('auth')->name('hub.invite.consume');
});

// Public ICS calendar feed
Route::get('/ics/{company}/{token}.ics', IcsCalendarController::class)
    ->middleware('throttle:30,1')
    ->name('ics.feed');

// Public booking profile and job showcase
Route::get('/b/{slug}', [BookingProfileController::class, 'show'])
    ->middleware('throttle:60,1')
    ->name('public.booking-profile');
Route::post('/b/{slug}/request', [BookingProfileController::class, 'requestQuote'])
    ->middleware('throttle:5,10')
    ->name('public.booking-profile.request');

// The PDF behind the link in the invoice email: signed, so no account is needed.
Route::get('/invoices/{invoice}/pdf', InvoicePdfLinkController::class)
    ->middleware(['signed', 'throttle:30,1'])
    ->name('invoices.pdf.link');

Route::get('/sanctum/csrf-cookie', fn (): Response => response()->noContent());

Route::get('/reset-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
// Phase 9: throttle the email-send + reset endpoints. 5/min on send (prevents
// flooding a victim with reset emails), 10/min on reset confirmation (defends
// against token-guessing while leaving headroom for legitimate retries).
Route::post('/reset-password/send', [PasswordResetController::class, 'sendResetLink'])
    ->middleware('throttle:password-reset-send')
    ->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'handleReset'])
    ->middleware('throttle:10,1')
    ->name('password.update');

// Email verification routes
Route::get('/verify-email', [WebEmailVerificationController::class, 'showVerifyPage'])
    ->middleware('auth')
    ->name('verification.notice');
Route::post('/verify-email', [WebEmailVerificationController::class, 'verifyWithCode'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('verification.verify.code');
Route::post('/verify-email/resend', [WebEmailVerificationController::class, 'resendVerificationEmail'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.resend');
Route::get('/email/verify/{token}', [WebEmailVerificationController::class, 'verifyWithToken'])
    ->name('verification.verify.web');

Route::view('/privacy-policy', 'privacy-policy')->name('privacy');
Route::view('/terms-of-service', 'terms-of-service')->name('terms');
// The footer, registration and chat link to /terms: alias it to the same view.
Route::view('/terms', 'terms-of-service')->name('terms.short');
Route::view('/community-guidelines', 'community-guidelines')->name('guidelines');

Route::get('/account-deletion', [AccountDeletionController::class, 'show'])->name('account.delete');
Route::post('/account-deletion', [AccountDeletionController::class, 'requestDeletion'])->middleware('throttle:5,1')->name('account.delete.submit');
Route::get('/account-deletion/verify/{token}', [AccountDeletionController::class, 'verify'])->name('account.delete.verify');
Route::post('/account-deletion/confirm', [AccountDeletionController::class, 'destroy'])->middleware('throttle:10,1')->name('account.delete.destroy');
Route::view('/support', 'support')->name('support');
Route::view('/legal/copyright', 'legal.copyright')->name('legal.copyright');
// The Estimate API's terms, data processing agreement, subprocessors and Mexican privacy notice.
Route::get('/legal/{document}/{language?}', LegalDocumentController::class)
    ->where(['document' => 'api-terms|dpa|subprocessors|privacidad-mx', 'language' => 'es'])->name('legal.document');

// Chat attachment public access via token (no auth required)
Route::get('/portal/chat/attachment/{token}/{file}', [ChatAttachmentController::class, 'show'])
    ->name('portal.chat.attachment.show');

// Web Platform Authentication Routes
Route::get('/login', [WebAuthController::class, 'showLogin'])->name('web.login');
// "/portal" by itself: the sign-in page sends a signed-in reader on to their own home.
Route::redirect('/portal', '/login');
Route::post('/login', [WebAuthController::class, 'login'])->middleware(['throttle:10,1', 'two-factor.defer'])->name('web.login.post');
Route::get('/register', [WebAuthController::class, 'showRegister'])->name('web.register');
Route::post('/register', [WebAuthController::class, 'register'])->name('web.register.post');
// One route for both invitations: a contractor inviting another contractor,
// or a contractor inviting a customer (CreateClientInviteAction builds that link).
Route::get('/invite/{code}', [InviteLandingController::class, 'show'])
    ->where('code', '[A-Za-z0-9]{6,32}')
    ->middleware('throttle:30,1')
    ->name('invite.landing');
Route::post('/logout', [WebAuthController::class, 'logout'])->name('web.logout');

// Google OAuth Routes (Login)
Route::get('/auth/google', [WebAuthController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [WebAuthController::class, 'handleGoogleCallback'])->middleware('two-factor.defer')->name('auth.google.callback');

// Google Calendar OAuth Routes (Calendar Integration)
Route::middleware('auth')->group(function (): void {
    Route::get('/google-calendar/callback', [GoogleCalendarController::class, 'callback'])->name('google-calendar.callback');
    // JSON endpoints for React
});

// The signed-in portal: contractors, clients and the account pages they share.
require __DIR__.'/web/portal.php';

// Two-factor sign-in and password confirmation (E3 B6).
require __DIR__.'/web/security.php';

// Admin Authentication Routes
Route::get('/admin', fn (): RedirectResponse => redirect('/admin/login'));
Route::get('/admin/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->middleware(['throttle:10,1', 'two-factor.defer'])->name('admin.login.post');

// Dashboard Routes - Protected by auth and admin middleware
Route::middleware(['auth', 'admin'])->group(function (): void {
    // The old panel is gone; its addresses open the panel that replaced it.
    Route::get('/dashboard', fn (): RedirectResponse => redirect('/dashboard/v2'))->name('dashboard');
    Route::get('/dashboard/{page}', fn (): RedirectResponse => redirect('/dashboard/v2'))
        ->where('page', 'legacy|users|contractors|pending-contractors|appointments|listings|support|admins|roles|activities|calendar|contractor-calendar|notifications|guide');
});
Route::get('/api/specialties', function (): JsonResponse {
    $iconMap = [
        'plumber' => '🔧',
        'electrician' => '⚡',
        'carpenter' => '🪵',
        'painter' => '🎨',
        'mason-builder' => '🧱',
        'hvac' => '❄️',
        'gardener' => '🌿',
        'cleaning' => '🧹',
        'locksmith' => '🔐',
        'appliance-technician' => '🔌',
        'general-contractor' => '🏗️',
        'it-networking' => '💻',
        'moving' => '📦',
        'windows' => '🪟',
        'drywall' => '🛠️',
        'solar' => '☀️',
        'flooring' => '📐',
        'roofing' => '🏠',
        'doors' => '🚪',
    ];

    $specialties = Specialty::query()
        ->with(['subtypes' => static function (Relation $query): void {
            $query->orderBy('name');
        }])
        ->orderBy('name')
        ->get();

    if ($specialties->isEmpty()) {
        return response()->json([]);
    }

    $payload = $specialties->map(static function (Specialty $specialty) use ($iconMap): array {
        $icon = $iconMap[$specialty->slug] ?? '⚡';

        return [
            'id' => $specialty->id,
            'name' => $specialty->name,
            'slug' => $specialty->slug,
            'icon' => $icon,
            'subtypes' => $specialty->subtypes->map(static fn (SpecialtySubtype $subtype): array => [
                'id' => $subtype->id,
                'name' => $subtype->name,
                'tags' => $subtype->tags ?? [],
                'icon' => $icon,
            ]),
        ];
    });

    return response()->json($payload);
});

// App universal-link fallback: when the app is installed the OS opens it
// directly and this route never runs; otherwise offer the app scheme and
// the store badges. The path after /app mirrors the app's internal routes.
Route::get('/app/{path?}', function (?string $path = null): Factory|View {
    $clean = trim($path ?? '', '/');

    return view('app-link', ['appUri' => 'hometownwf://'.$clean]);
})->where('path', '.*')->name('app.link');

// The open edition's front door: the marketplace's home page stays on myhomet.com.
Route::redirect('/', '/login')->name('home');
