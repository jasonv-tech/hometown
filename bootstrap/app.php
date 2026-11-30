<?php

declare(strict_types=1);

use App\Exceptions\PublicApi\Problem;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\DeferToTwoFactor;
use App\Http\Middleware\EnforceAppVersion;
use App\Http\Middleware\EnsureEntitled;
use App\Http\Middleware\EnsureContractorVerified;
use App\Http\Middleware\EnsureNotSuspended;
use App\Http\Middleware\EnsurePanelIsOn;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsClient;
use App\Http\Middleware\EnsureUserIsContractor;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\InjectProfileContext;
use App\Http\Middleware\MoveToCanonicalHost;
use App\Http\Middleware\PublicApi\ApiRateLimit;
use App\Http\Middleware\PublicApi\AuthenticateApiKey;
use App\Http\Middleware\PublicApi\EnsureApiScope;
use App\Http\Middleware\PublicApi\MeterApiRequest;
use App\Http\Middleware\PublicApi\NegotiateVersion;
use App\Http\Middleware\PublicApi\PublicApiIdempotency;
use App\Http\Middleware\PublicApi\RequireRecordsAddon;
use App\Http\Middleware\PublicApi\ResolveBusinessSubject;
use App\Http\Middleware\RequireConfirmedPassword;
use App\Http\Middleware\RequireTwoFactorForRole;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ThrottleRequestsPerRoute;
use App\Http\Middleware\TrackUserIp;
use App\Support\Typed;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // The marketplace's SEO pages; the open edition ships without them.
            if (is_file(base_path('routes/seo.php'))) {
                Route::middleware('seo')
                    ->group(base_path('routes/seo.php'));
            }

            Route::middleware(['web', 'auth', 'admin', 'two-factor.role:platform.manage,store.manage,billing.entitlements.manage,billing.credits.manage,translations.manage,developers.manage', HandleInertiaRequests::class])
                ->prefix('dashboard/v2')
                ->name('admin.v2.')
                ->group(base_path('routes/admin-v2.php'));

            // OAuth: consent on the web host, tokens on the API host (E4 B12).
            Route::group([], base_path('routes/oauth.php'));

            // The Business API: a pro's own business on the same host, with its own guard (E4).
            Route::domain(config('platform.host'))
                ->middleware('platform-business')
                ->prefix('v1')
                ->group(base_path('routes/platform-v1-business.php'));

            // The Estimate API: its own host, a key and no session (E2).
            Route::domain(config('platform.host'))
                ->middleware('platform')
                ->prefix('v1')
                ->group(base_path('routes/platform-v1.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // First, so every response carries its id, the SEO pages, webhooks
        // and errors included, and every log line and AI call can be traced
        // back to it.
        $middleware->prepend(AssignRequestId::class);

        // nginx talks to PHP-FPM over FastCGI, so the client's address arrives as REMOTE_ADDR. Only a proxy on this
        // machine may speak for it; an X-Forwarded-For from anywhere else is ignored, and with it the attempt to spend
        // someone else's per-IP budget.
        $middleware->trustProxies(at: ['127.0.0.1']);

        // Always enable Sanctum stateful API middleware so web session cookies
        // can authenticate against auth:sanctum routes in first-party clients.
        $middleware->statefulApi();

        // A page asked for on wfskills.com moves to myhomet.com before anything else runs, the session included.
        $middleware->prependToGroup('web', MoveToCanonicalHost::class);
        $middleware->prependToGroup('seo', MoveToCanonicalHost::class);

        // Track authenticated user IPs for public chat access control
        $middleware->appendToGroup('web', TrackUserIp::class);

        // Hardened response headers (HSTS, CSP with nonce, X-CTO, Referrer-Policy, etc.)
        $middleware->appendToGroup('web', SecurityHeaders::class);
        $middleware->appendToGroup('seo', SecurityHeaders::class);

        // The Estimate API: the key first, then every answer metered, versioned and rate-limited.
        $middleware->group('platform', [
            AuthenticateApiKey::class,
            MeterApiRequest::class,
            NegotiateVersion::class,
            ApiRateLimit::class,
            SubstituteBindings::class,
        ]);

        // The Business API: the subject from the credential, then the same metering, versioning and limits.
        $middleware->group('platform-business', [
            ResolveBusinessSubject::class,
            MeterApiRequest::class,
            NegotiateVersion::class,
            ApiRateLimit::class,
            SubstituteBindings::class,
        ]);

        // Stateless middleware group for public SEO pages (bot-heavy traffic).
        // Excludes StartSession to prevent crawlers from inflating the sessions table.
        $middleware->group('seo', [
            SubstituteBindings::class,
        ]);

        // Alias de middleware
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'permission' => CheckPermission::class,
            'contractor' => EnsureUserIsContractor::class,
            'panel.on' => EnsurePanelIsOn::class,
            'contractor.verified' => EnsureContractorVerified::class,
            'client' => EnsureUserIsClient::class,
            'profile.context' => InjectProfileContext::class,
            'not-suspended' => EnsureNotSuspended::class,
            'entitled' => EnsureEntitled::class,
            'app-version' => EnforceAppVersion::class,
            // Each route keeps its own count (ThrottleRequestsPerRoute).
            'throttle' => ThrottleRequestsPerRoute::class,
            'password.confirm' => RequireConfirmedPassword::class,
            'two-factor.role' => RequireTwoFactorForRole::class,
            'two-factor.defer' => DeferToTwoFactor::class,
            'platform.scope' => EnsureApiScope::class,
            'platform.idempotency' => PublicApiIdempotency::class,
            'platform.records' => RequireRecordsAddon::class,
        ]);

        // Exclude public chat from CSRF verification
        $middleware->validateCsrfTokens(except: [
            '/public-chat/send',
            '/csp-report',
            // Mail clients post one-click unsubscribes without a session.
            '/email/unsubscribe/*',
            '/email/news/*',
        ]);

        // Redirect unauthenticated users based on route
        $middleware->redirectGuestsTo(function (Request $request): string {
            // If accessing admin routes, redirect to admin login
            if (
                $request->is('admin/*') ||
                $request->is('admin') ||
                $request->is('dashboard') ||
                $request->is('dashboard/*')
            ) {
                return route('admin.login');
            }

            // Otherwise, redirect to web login
            return route('web.login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport(Problem::class);

        // On the API's host every error is problem+json; the app and the site keep theirs.
        $exceptions->render(function (Throwable $e, Request $request): ?JsonResponse {
            if ($request->getHost() !== config('platform.host')) {
                return null;
            }

            $problem = match (true) {
                $e instanceof Problem => $e,
                $e instanceof ValidationException => Problem::make(
                    'validation_failed',
                    Typed::string(collect($e->errors())->flatten()->first()),
                    (string) array_key_first($e->errors()),
                    extra: ['errors' => collect($e->errors())->flatMap(fn (mixed $messages, int|string $param): array => array_map(fn (mixed $m): array => ['param' => (string) $param, 'code' => 'invalid', 'detail' => Typed::string($m)], (array) $messages))->values()->all()],
                ),
                $e instanceof NotFoundHttpException,
                $e instanceof ModelNotFoundException => Problem::make('not_found', 'Nothing here. The API lives under /v1.'),
                $e instanceof MethodNotAllowedHttpException => Problem::make('method_not_allowed', 'This path does not take '.$request->method().'.', headers: array_intersect_key($e->getHeaders(), ['Allow' => true])),
                $e instanceof PostTooLargeException => Problem::make('payload_too_large', 'The request body is too large.'),
                $e instanceof HttpExceptionInterface && $e->getStatusCode() === 503 => Problem::make('service_unavailable', 'The API is down for maintenance. Try again in a few minutes.', headers: ['Retry-After' => '60']),
                default => Problem::make('internal_error', 'Something went wrong on our side. Quote the request_id if you contact us.'),
            };

            return $problem->render($request);
        });
    })
    ->create();
