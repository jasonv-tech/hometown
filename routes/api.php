<?php

declare(strict_types=1);

use App\Http\Controllers\Api\App\AppInvoiceController;
use App\Http\Controllers\Api\App\AppJobPhotoController;
use App\Http\Controllers\Api\App\AppQuoteController;
use App\Http\Controllers\Api\App\AppReceiptPhotoController;
use App\Http\Controllers\Api\App\CapabilitiesController;
use App\Http\Controllers\Api\App\CreditsController;
use App\Http\Controllers\Api\App\EstimatorController;
use App\Http\Controllers\Api\App\FeedbackController;
use App\Http\Controllers\Api\App\GoogleReviewsConnectionController;
use App\Http\Controllers\Api\App\JobGuideController;
use App\Http\Controllers\Api\App\JobReferralController;
use App\Http\Controllers\Api\App\JobShowcaseController;
use App\Http\Controllers\Api\App\MagicLinkController;
use App\Http\Controllers\Api\App\MapsController;
use App\Http\Controllers\Api\App\PhoneSettingsController;
use App\Http\Controllers\Api\App\HomeTilesController;
use App\Http\Controllers\Api\App\PluginController;
use App\Http\Controllers\Api\App\ProFavoritesController;
use App\Http\Controllers\Api\App\PromoCodeController;
use App\Http\Controllers\Api\App\ProspectController;
use App\Http\Controllers\Api\App\PunchListController;
use App\Http\Controllers\Api\App\ServiceRequestController;
use App\Http\Controllers\Api\App\TextParseController;
use App\Http\Controllers\Api\App\TrackingController;
use App\Http\Controllers\Api\App\VerificationController;
use App\Http\Controllers\Api\App\VersionPolicyController;
use App\Http\Controllers\Api\AppProjectController;
use App\Http\Controllers\Api\Auth\AppleAuthController;
use App\Http\Controllers\Api\Auth\AppleWebhookController;
use App\Http\Controllers\Api\Auth\GoogleAuthController;
use App\Http\Controllers\Api\GoogleReviewsController;
use App\Http\Controllers\Api\PersonalizedPromptsController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\SmsConsentController;
use App\Http\Controllers\Api\Social\BlockController;
use App\Http\Controllers\Api\Social\ConnectionController;
use App\Http\Controllers\Api\Social\FeedController;
use App\Http\Controllers\Api\Social\PublicProfileController;
use App\Http\Controllers\Api\Social\ReportController;
use App\Http\Controllers\Api\Social\SaveController;
use App\Http\Controllers\Api\StreamingChatController;
use App\Http\Controllers\Api\Sync\AppCustomerController;
use App\Http\Controllers\Api\Sync\AppJobController;
use App\Http\Controllers\Api\Sync\AppMileageController;
use App\Http\Controllers\Api\Sync\AppReceiptController;
use App\Http\Controllers\Api\Sync\DeviceTokenController;
use App\Http\Controllers\Api\Sync\StartTrialController;
use App\Http\Controllers\Api\Sync\SubscriptionController;
use App\Http\Controllers\Api\Sync\SyncController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatAttachmentController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ChatThreadController;
use App\Http\Controllers\Contractor\AvailabilityController;
use App\Http\Controllers\Contractor\CalendarController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PasswordCodeController;
use App\Http\Controllers\PublicStatsController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Web\ShowcaseController;
use App\Http\Controllers\Webhooks\EmailWebhookController;
use App\Http\Controllers\Webhooks\GoogleReviewsPubSubController;
use App\Http\Controllers\Webhooks\RevenueCatWebhookController;
use App\Http\Controllers\Webhooks\StripeBillingWebhookController;
use App\Http\Controllers\Webhooks\StripeThinWebhookController;
use App\Http\Controllers\Webhooks\StripeWebhookController;
use App\Http\Controllers\Webhooks\TelnyxWebhookController;
use App\Models\Social\FeedPost;
use App\Models\Social\PostMedia;
use App\Models\Specialty;
use App\Services\Social\WebSizedImage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Health check endpoint for mobile app connectivity testing
Route::get('/health', fn (): JsonResponse => response()->json([
    'status' => 'ok',
    'timestamp' => now()->toIso8601String(),
    'server' => 'wfskills-api',
]));

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth-credentials');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-credentials');
Route::post('/auth/google', [GoogleAuthController::class, 'login'])->middleware('throttle:auth-social');
Route::post('/auth/apple', [AppleAuthController::class, 'login'])->middleware('throttle:auth-social');

// Apple Server-to-Server Notifications (webhook)
Route::post('/webhooks/apple', [AppleWebhookController::class, 'handle']);

// RevenueCat subscriber webhook (mobile IAP entitlements). Auth via bearer
// token configured in the RevenueCat dashboard, not Sanctum.
Route::post('/iap/revenuecat-webhook', [RevenueCatWebhookController::class, 'handle']);

// Magic link public endpoints (customer photo upload, token-gated, no auth).
Route::get('/magic-links/{token}', [MagicLinkController::class, 'show']);
Route::post('/magic-links/{token}/upload', [MagicLinkController::class, 'upload']);

Route::get('/public/stats', PublicStatsController::class);
Route::post('/webhooks/google/reviews', GoogleReviewsPubSubController::class)->middleware('throttle:120,1');
Route::get('/public/google-reviews', GoogleReviewsController::class)->middleware('throttle:60,1');
// The public wall of finished work: what it was, what it cost, and which state it was in. No auth, and nothing of the
// customer in the payload. Throttled like every other public endpoint here: it is unauthenticated and serves full-size
// photos, so an unthrottled loop is pure egress cost.
Route::get('/public/showcase', [ShowcaseController::class, 'index'])
    ->middleware('throttle:60,1');

// Chat attachment public access via token (no auth required)
Route::get('/chat/attachment/{token}/{file}', [ChatAttachmentController::class, 'show'])
    ->name('chat.attachment.show');
// Streaming endpoints (no auth required for guest chat)

// The link in older verification emails. It now goes to the web page, where
// only the account's own session can verify it (WebEmailVerificationController).
Route::redirect('/email/verify/{token}', '/email/verify/{token}')
    ->name('verification.verify');

// Read before signing in, so an outdated app can say why it stopped.
Route::get('/app/version-policy', VersionPolicyController::class)->middleware('throttle:60,1');

Route::middleware('auth:sanctum')->group(function (): void {

    // --- Mobile app sync (offline-first CRM) ---
    Route::prefix('sync')->group(function (): void {
        Route::get('/all', [SyncController::class, 'all']);
    });
    Route::get('/jobs', [AppJobController::class, 'index']);
    Route::post('/jobs', [AppJobController::class, 'store']);
    Route::patch('/jobs/{clientId}', [AppJobController::class, 'update']);
    Route::delete('/jobs/{clientId}', [AppJobController::class, 'destroy']);
    Route::get('/jobs/{clientId}/photos', [AppJobPhotoController::class, 'index']);
    Route::post('/jobs/{clientId}/photos', [AppJobPhotoController::class, 'store']);
    Route::delete('/jobs/{clientId}/photos/{photoId}', [AppJobPhotoController::class, 'destroy']);

    // Finished work the contractor chose to show. One tap from the job detail;
    // the GET says whether it qualifies and what is missing when it does not.
    Route::get('/jobs/{clientId}/showcase', [JobShowcaseController::class, 'show']);
    // not-suspended, like every other route that puts user content in front of
    // other people. This one puts it on the company's public website.
    Route::post('/jobs/{clientId}/showcase', [JobShowcaseController::class, 'store'])
        ->middleware(['not-suspended', 'throttle:20,1']);
    Route::delete('/jobs/{clientId}/showcase', [JobShowcaseController::class, 'destroy']);
    Route::get('/customers', [AppCustomerController::class, 'index']);
    Route::post('/customers', [AppCustomerController::class, 'store']);

    // Mobile receipts + mileage
    Route::post('/receipts/{clientId}/photo', [AppReceiptPhotoController::class, 'store']);
    Route::delete('/receipts/{clientId}/photo', [AppReceiptPhotoController::class, 'destroy']);
    Route::post('/receipts', [AppReceiptController::class, 'store']);
    Route::patch('/receipts/{clientId}', [AppReceiptController::class, 'update']);
    Route::delete('/receipts/{clientId}', [AppReceiptController::class, 'destroy']);
    Route::post('/mileage', [AppMileageController::class, 'store']);

    // Consumer projects (docs C-04): umbrella over bookable steps
    Route::get('/projects', [AppProjectController::class, 'index']);
    Route::post('/projects', [AppProjectController::class, 'store']);
    Route::post('/projects/plan', [AppProjectController::class, 'plan'])
        ->middleware('throttle:15,1');
    Route::get('/projects/{id}', [AppProjectController::class, 'show']);
    Route::patch('/projects/{id}', [AppProjectController::class, 'update']);
    Route::delete('/projects/{id}', [AppProjectController::class, 'destroy']);
    Route::post('/projects/{id}/steps', [AppProjectController::class, 'addStep']);
    Route::patch('/projects/{id}/steps/{stepId}', [AppProjectController::class, 'updateStep']);
    Route::delete('/projects/{id}/steps/{stepId}', [AppProjectController::class, 'destroyStep']);

    // Mobile push tokens
    Route::post('/devices/register', [DeviceTokenController::class, 'register']);
    Route::delete('/devices/{token}', [DeviceTokenController::class, 'destroy']);

    // Subscription mirror (RevenueCat entitlements, server-side check)
    Route::get('/subscription', [SubscriptionController::class, 'show']);
    Route::post('/subscription/trial', StartTrialController::class)->middleware('throttle:5,1');

    // What the app may show and do, decided here (E4 design 5.3).
    Route::middleware('app-version')->prefix('app')->group(static function (): void {
        Route::get('/capabilities', CapabilitiesController::class);
        Route::get('/plugins', [PluginController::class, 'index']);
        Route::post('/plugins/{slug}/activate', [PluginController::class, 'activate'])->middleware('throttle:20,1');
        Route::post('/plugins/{slug}/deactivate', [PluginController::class, 'deactivate'])->middleware('throttle:20,1');
        Route::put('/home-tiles', [HomeTilesController::class, 'update'])->middleware('throttle:30,1');
        Route::get('/credits', CreditsController::class);
        Route::get('/service-requests', [ServiceRequestController::class, 'index']);
        Route::post('/service-requests', [ServiceRequestController::class, 'store'])->middleware('throttle:10,1');
        Route::post('/reviews/google/connect', [GoogleReviewsConnectionController::class, 'connect'])->middleware('throttle:5,1');
        Route::get('/reviews/google', [GoogleReviewsConnectionController::class, 'show']);
        Route::delete('/reviews/google', [GoogleReviewsConnectionController::class, 'destroy']);
    });

    // Contractor prospecting: find local businesses by trade + place, then work the list. Search is throttled
    // separately: each call is a billable Places request, so a stuck retry loop must not run up the Google bill. It is
    // a Tier 1 feature; the saved list stays free to read.
    Route::get('/app/prospects/search', [ProspectController::class, 'search'])
        ->middleware(['throttle:30,1', 'entitled:prospects.search']);
    Route::get('/app/prospects', [ProspectController::class, 'index']);
    Route::post('/app/prospects', [ProspectController::class, 'store']);
    Route::patch('/app/prospects/{prospect}', [ProspectController::class, 'update']);
    Route::post('/app/prospects/{prospect}/notes', [ProspectController::class, 'addNote']);
    Route::delete('/app/prospects/{prospect}', [ProspectController::class, 'destroy']);

    // --- Mobile app: estimator, quotes, invoices, magic links, verification, phone (Phase D) ---
    Route::post('/estimator/photo', [EstimatorController::class, 'photo']);
    // Paid features that call the model: without Tier 1 the app shows its paywall.
    Route::post('/receipts/parse', [TextParseController::class, 'receipt'])->middleware('entitled:receipt.parse');
    // Free-text message → structured job fields for the New Job form.
    Route::post('/jobs/parse-text', [TextParseController::class, 'job'])->middleware('entitled:job.parse_text');
    // The "How To Guide" button: what the work involves, plus a low and high the pricing engine computed rather than
    // the model recalled. Tier 1: the AI features are for subscribers.
    Route::post('/jobs/how-to', JobGuideController::class)->middleware('entitled:job.guide');
    // Photo of a punch list → structured tasks for the job checklist (Tier 1).
    Route::post('/punch-list/parse-photo', [PunchListController::class, 'photo']);

    Route::get('/quotes', [AppQuoteController::class, 'index']);
    Route::post('/quotes', [AppQuoteController::class, 'store']);
    Route::patch('/quotes/{clientId}', [AppQuoteController::class, 'update']);
    Route::post('/quotes/{clientId}/send', [AppQuoteController::class, 'send']);
    Route::delete('/quotes/{clientId}', [AppQuoteController::class, 'destroy']);

    Route::get('/invoices', [AppInvoiceController::class, 'index']);
    Route::post('/invoices', [AppInvoiceController::class, 'store']);
    Route::patch('/invoices/{clientId}', [AppInvoiceController::class, 'update']);
    Route::post('/invoices/{clientId}/send', [AppInvoiceController::class, 'send']);
    Route::delete('/invoices/{clientId}', [AppInvoiceController::class, 'destroy']);

    Route::post('/magic-links', [MagicLinkController::class, 'store']);

    Route::get('/verification/status', [VerificationController::class, 'status']);
    Route::post('/verification/submit', [VerificationController::class, 'submit']);

    Route::get('/settings/phone', [PhoneSettingsController::class, 'show']);
    Route::post('/settings/phone', [PhoneSettingsController::class, 'update']);

    // Live "Uber-style" en-route tracking for appointments.
    Route::post('/app/appointments/{appointment}/tracking', [TrackingController::class, 'push']);
    Route::get('/app/appointments/{appointment}/tracking', [TrackingController::class, 'show']);
    Route::delete('/app/appointments/{appointment}/tracking', [TrackingController::class, 'stop']);

    // Pro-to-pro job referrals (refer a job to a nearby pro).
    Route::get('/app/job-referrals/{appointmentId}/nearby-pros', [JobReferralController::class, 'nearbyPros']);
    Route::post('/app/job-referrals', [JobReferralController::class, 'store']);
    // No pro nearby is signed up: hand it to the team to place by hand.
    Route::post('/app/job-referrals/to-staff', [JobReferralController::class, 'toStaff']);
    // Answering a referral from the phone, so a pro handed a job does not need a browser to take it.
    Route::get('/app/job-referrals/inbox', [JobReferralController::class, 'inbox']);
    Route::get('/app/job-referrals/settlements', [JobReferralController::class, 'settlements']);
    Route::post('/app/job-referrals/{referral}/accept', [JobReferralController::class, 'accept']);
    Route::post('/app/job-referrals/{referral}/decline', [JobReferralController::class, 'decline']);
    // Pros kept at hand to refer jobs to, wherever they work.
    Route::get('/app/pros/search', [ProFavoritesController::class, 'search'])->middleware('throttle:60,1');
    Route::post('/app/pro-favorites', [ProFavoritesController::class, 'store']);
    Route::delete('/app/pro-favorites/{companyId}', [ProFavoritesController::class, 'destroy'])->whereNumber('companyId');

    Route::post('/app/promo/redeem', [PromoCodeController::class, 'redeem'])
        ->middleware('throttle:10,1');
    Route::get('/app/referral', [PromoCodeController::class, 'referral']);

    Route::post('/app/feedback', [FeedbackController::class, 'store'])
        ->middleware('throttle:20,10');

    // Auth
    Route::get('/user', [UserController::class, 'current']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/user/password', [AuthController::class, 'updatePassword']);

    // Email verification
    Route::post('/email/send-verification', [EmailVerificationController::class, 'sendVerificationEmail'])
        ->middleware('throttle:6,1');
    Route::post('/email/verify', [EmailVerificationController::class, 'verifyWithCode'])
        ->middleware('throttle:10,1');

    // Onboarding
    Route::get('/onboarding/progress', [OnboardingController::class, 'progress']);
    Route::post('/onboarding/update', [OnboardingController::class, 'update']);

    // User profile
    Route::put('/user/profile', [UserController::class, 'updateProfile']);
    Route::post('/user/avatar', [UserController::class, 'uploadAvatar']);
    Route::put('/user/settings', [UserController::class, 'updateSettings']);
    Route::post('/sms/opt-in', [SmsConsentController::class, 'store'])->middleware('throttle:10,1');

    // Profile switching (dual profile system)
    Route::get('/profile/completeness', [ProfileController::class, 'completeness']);
    Route::post('/profile/become-contractor', [ProfileController::class, 'becomeContractor']);

    // Streaming portal chat endpoint
    Route::post('/chats/{chatId}/stream', [StreamingChatController::class, 'streamPortalChat'])->whereNumber('chatId');

    // Chat
    Route::get('/chats', [ChatController::class, 'index']);
    Route::post('/chats', [ChatController::class, 'store']);
    // Pro-to-pro direct message: find-or-create a 1:1 thread. Must precede
    // /chats/{id} so "direct-message" isn't captured as an id.
    Route::post('/chats/direct-message', [ChatController::class, 'directMessage']);
    Route::post('/chats/start-sms', [ChatController::class, 'startSms']);
    Route::get('/chats/{id}', [ChatController::class, 'show']);
    // routes/api.php
    Route::post('/chats/{threadId}/messages', [ChatController::class, 'addMessage']);
    Route::get('/chats/{threadId}/has-new/{lastId}', [ChatController::class, 'hasNewMessages']);
    // Standard messaging affordances: delete a message / delete a conversation.
    Route::delete('/chats/{threadId}/messages/{messageId}', [ChatController::class, 'deleteMessage']);
    Route::delete('/chats/{threadId}', [ChatController::class, 'deleteThread']);

    Route::post('/chats/migrate-session', [ChatThreadController::class, 'migrateGuestThread'])
        ->middleware('throttle:5,1');

    // Chat messages (opcional)

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::put('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::put('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);
    Route::delete('/notifications', [NotificationController::class, 'clearAll']);

    // Chat Attachments
    Route::get('/chat/attachment/{id}/refresh-token', [ChatAttachmentController::class, 'refreshToken'])
        ->name('chat.attachment.refresh');
    Route::get('/chat/attachment/{token}/download', [ChatAttachmentController::class, 'download'])
        ->name('chat.attachment.download');

    // Account deletion
    Route::delete('/user/account', [UserController::class, 'deleteAccount']);

    // Nueva ruta para completar perfil de compañía

    // Listings del contratista

    Route::get('/chats/{thread}/ai-status', [ChatController::class, 'aiStatus']);
    Route::get('/chats/{thread}/pulse', [ChatController::class, 'pulse']);
    Route::post('/chats/{thread}/typing', [ChatController::class, 'typing'])->middleware('throttle:120,1');
    Route::post('/chats/{thread}/read', [ChatController::class, 'markRead']);
    Route::post('/chats/{thread}/ai-active', [ChatController::class, 'setAiActive']);

    // Personalized prompts for chat (used by mobile app)
    Route::get('/chat/personalized-prompts', [PersonalizedPromptsController::class, 'index']);
    Route::post('/chat/personalized-prompts/invalidate', [PersonalizedPromptsController::class, 'invalidateCache']);

    // Chat autocomplete for intelligent suggestions (home services focused)

    Route::prefix('appointments')->group(function (): void {
        // lista todas las citas del usuario
        Route::get('/', [AppointmentController::class, 'index']);
        // 1-tap "book similar" from feed
        // detalle de cita
        Route::get('/{id}', [AppointmentController::class, 'show']);
        // cancelar cita
        Route::post('/{id}/cancel', [AppointmentController::class, 'cancel']);
        // marcar completada
        Route::post('/{id}/complete', [AppointmentController::class, 'complete']);
        // reagendar cita
        Route::post('/{id}/reschedule', [AppointmentController::class, 'reschedule']);

        Route::post('/{id}/status', [AppointmentController::class, 'updateStatus']);
        Route::get('/{id}/available-slots', [AppointmentController::class, 'availableSlots']);
        Route::post('/{id}/rate', [AppointmentController::class, 'rate']);
    });

    // Contractor specific endpoints
    Route::prefix('contractor')->group(function (): void {
        Route::get('/calendar/events', [CalendarController::class, 'events']);
        Route::get('/availability', [AvailabilityController::class, 'show']);
        Route::put('/availability', [AvailabilityController::class, 'update']);
    });

    // Support Tickets (user facing)
    Route::prefix('support')->group(function (): void {});

    // Google Calendar Integration
    Route::prefix('google-calendar')->group(function (): void {});

    // Social: public profiles + follows (Phase 2)
    Route::prefix('social')->name('social.')->group(function (): void {
        Route::patch('/me/profile', [PublicProfileController::class, 'updateMine'])
            ->middleware('not-suspended')
            ->name('me.profile.update');
        Route::post('/me/cover', [PublicProfileController::class, 'uploadCover'])
            ->middleware('not-suspended')
            ->name('me.cover.upload');

        Route::get('/users/{user}/profile', [PublicProfileController::class, 'show'])->name('users.profile');
        Route::get('/users/{user}/portfolio', [PublicProfileController::class, 'portfolio'])->name('users.portfolio');
        Route::get('/users/{user}/posts', [PublicProfileController::class, 'posts'])->name('users.posts');
        Route::get('/users/{user}/followers', [PublicProfileController::class, 'followers'])->name('users.followers');
        Route::get('/users/{user}/following', [PublicProfileController::class, 'following'])->name('users.following');

        Route::post('/users/{user}/follow', [PublicProfileController::class, 'follow'])
            ->middleware('not-suspended')
            ->name('users.follow');
        Route::delete('/users/{user}/follow', [PublicProfileController::class, 'unfollow'])
            ->middleware('not-suspended')
            ->name('users.unfollow');
    });

    // Chat extras: commonalities + media tab (Phase 3)
    Route::prefix('chat/threads/{thread}')->name('chat.thread.')->group(function (): void {});

    // Feed v1 (Phase 4)
    Route::prefix('social')->name('social.')->group(function (): void {
        Route::get('/feed', [FeedController::class, 'index'])->name('feed.index');
        Route::get('/posts/{post}', [FeedController::class, 'show'])->name('posts.show');
        Route::post('/posts', [FeedController::class, 'store'])->middleware('not-suspended')->name('posts.store');
        Route::delete('/posts/{post}', [FeedController::class, 'destroy'])->name('posts.destroy');
        Route::post('/posts/{post}/comments', [FeedController::class, 'comment'])->middleware('not-suspended')->name('posts.comment');
        Route::get('/posts/{post}/comments', [FeedController::class, 'comments'])->name('posts.comments');
        Route::delete('/posts/{post}/comments/{comment}', [FeedController::class, 'deleteComment'])->name('posts.comments.delete');
        Route::post('/posts/{post}/reactions', [FeedController::class, 'react'])->middleware('not-suspended')->name('posts.react');
        Route::delete('/posts/{post}/reactions/{kind}', [FeedController::class, 'unreact'])->name('posts.unreact');
        Route::post('/posts/{post}/share', [FeedController::class, 'share'])->middleware('not-suspended')->name('posts.share');
        Route::get('/hashtags/{slug}/posts', [FeedController::class, 'hashtag'])->name('hashtag');
        Route::get('/hashtags/trending', [FeedController::class, 'trendingHashtags'])->name('hashtags.trending');

        // Blocks
        Route::post('/users/{user}/block', [BlockController::class, 'block'])->middleware('not-suspended')->name('users.block');
        Route::delete('/users/{user}/block', [BlockController::class, 'unblock'])->name('users.unblock');
        Route::get('/me/blocks', [BlockController::class, 'index'])->name('me.blocks');

        // Saved posts
        Route::post('/posts/{post}/save', [SaveController::class, 'save'])->middleware('not-suspended')->name('posts.save');
        Route::delete('/posts/{post}/save', [SaveController::class, 'unsave'])->name('posts.unsave');
        Route::get('/me/saved', [SaveController::class, 'index'])->name('me.saved');

        // Connections (request/accept/decline + lists). Static segments are
        // declared before the {connection} wildcard so they bind correctly.
        Route::get('/connections', [ConnectionController::class, 'index'])->name('connections.index');
        Route::get('/connections/requests', [ConnectionController::class, 'requests'])->name('connections.requests');
        Route::post('/connections/{user}', [ConnectionController::class, 'request'])->middleware('not-suspended')->name('connections.request');
        Route::post('/connections/{connection}/accept', [ConnectionController::class, 'accept'])->middleware('not-suspended')->name('connections.accept');
        Route::delete('/connections/{connection}', [ConnectionController::class, 'decline'])->name('connections.decline');
    });

    // Forum (Phase 5)
    Route::prefix('forum')->name('forum.')->group(function (): void {});

    // Reports and the user's own moderation status
    Route::prefix('moderation')->name('moderation.')->group(function (): void {
        Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');
    });
});

// Public route for token-based post media access (mirrors chat-attachments pattern)
Route::get('/post-media/{token}', function (string $token): StreamedResponse {
    $media = PostMedia::query()->where('access_token', $token)->firstOrFail();
    // Media inherits its post's moderation: media rows aren't moderated independently, so gate on the parent post being
    // approved (or the media itself, for forward-compat), not on the media's own pending default. A rejected image
    // never serves, whatever its post says. More in docs/internal/audit/api.md.
    $rejected = $media->moderation_status === PostMedia::MODERATION_REJECTED;
    $approved = ! $rejected
        && ($media->moderation_status === PostMedia::MODERATION_APPROVED
            || $media->post?->moderation_status === FeedPost::MODERATION_APPROVED);
    abort_unless($approved, 403);

    // The feed gets a web-sized copy; the full-screen viewer asks for the original with ?full=1. Serving camera
    // originals to a scrolling feed was 132 MB to open the page once, which on mobile data reads as photos that load
    // very slowly and photos that never arrive at all.
    $path = $media->path;

    if (! request()->boolean('full')) {
        $path = resolve(WebSizedImage::class)->pathFor($media) ?? $media->path;
    }

    return Storage::disk($media->disk)->response($path, null, [
        'Cache-Control' => 'private, max-age=604800',
    ]);
})->name('post.media.show');

// More social routes can hang off the auth group above

Route::prefix('services')->group(function (): void {
    // listar servicios públicos
    // ver detalles de un servicio
});

// Webhooks (no auth, signature-verified)
Route::prefix('webhooks')->group(function (): void {
    Route::post('/stripe', [StripeWebhookController::class, 'handle']);
    // The Estimate API's billing: snapshot events and the thin-event destination, each with its own secret.
    Route::post('/stripe-billing', StripeBillingWebhookController::class)->name('stripe.billing.webhook');
    Route::post('/stripe-thin', StripeThinWebhookController::class)->name('stripe.thin.webhook');
    // Telnyx Messaging (10DLC SMS): status callbacks + inbound + STOP/HELP.
    Route::post('/telnyx', [TelnyxWebhookController::class, 'handle'])->name('telnyx.webhook');
    Route::post('/email/webhook', [EmailWebhookController::class, 'handle']);
});

// Maps proxy, available to anonymous users too (the app is offline-first and lets anonymous pros add local
// customers/jobs, which need address autocomplete + map previews). The Google key is IP-restricted to this server and
// never reaches the client, and a throttle caps abuse of the proxied Google quota.
Route::middleware('throttle:60,1')->group(function (): void {
    Route::get('/app/places/autocomplete', [MapsController::class, 'autocomplete']);
    Route::get('/app/places/{placeId}', [MapsController::class, 'details']);
    Route::get('/app/geocode', [MapsController::class, 'geocode']);
    Route::get('/app/staticmap', [MapsController::class, 'staticMap']);
    Route::get('/app/routemap', [MapsController::class, 'routeMap']);
    // Driving route polyline for the app's interactive Google Map (Uber-style).
    Route::get('/app/directions', [MapsController::class, 'directions']);
});

Route::middleware('throttle:6,1')->group(function (): void {
    Route::post('/password/send-code', [PasswordCodeController::class, 'sendCode']);
    Route::post('/password/verify-code', [PasswordCodeController::class, 'verifyCode']);
});

Route::get('/specialties', fn (): Collection => Specialty::with('subtypes')->get());
