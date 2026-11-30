<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\SiteHost;
use Closure;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * A page visit on an old address (app.legacy_hosts) gets a 301 to the same path on APP_URL's host; a browser
 * with a session there goes by /session/arrive and lands signed in. What cannot follow a redirect stays: other
 * methods, fetch calls and STAYS. It runs before the session starts, so a crawler costs no session row.
 */
final class MoveToCanonicalHost
{
    /** Cookie set when a browser has been through the handoff; it is then sent with a plain 301. */
    public const string MOVED_COOKIE = 'wf_moved';

    /** The app's API and universal links, calendar feeds, the old sitemap that leads crawlers to each 301, the handoff. */
    private const array STAYS = ['api/*', 'app', 'app/*', '.well-known/*', 'ics/*', 'robots.txt', 'sitemap.xml', 'sitemaps/*', 'session/depart'];

    /** OAuth callbacks: the state they check sits in the session on the new address, so they move as they are. */
    private const array AS_IS = ['auth/*/callback', 'google-calendar/callback'];

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->moves($request)) {
            return $next($request);
        }

        $root = 'https://'.SiteHost::canonical();
        $carriesSession = $this->isBrowser($request)
            && ! $request->cookies->has(self::MOVED_COOKIE)
            && ($request->cookies->has((string) config('session.cookie')) || $request->cookies->has($this->recallerName()));

        if ($carriesSession && ! $request->is(...self::AS_IS)) {
            return $this->send($request, $root.'/session/arrive?'.http_build_query(['from' => $request->getHost(), 'to' => $request->getRequestUri()]), 302);
        }

        return $this->send($request, $root.$request->getRequestUri(), 301);
    }

    private function moves(Request $request): bool
    {
        return SiteHost::isLegacy($request->getHost())
            && SiteHost::canonical() !== ''
            && in_array($request->getMethod(), ['GET', 'HEAD'], true)
            && ! $request->query->has('signature')
            && ! $request->is(...self::STAYS)
            && $this->isPageVisit($request);
    }

    /** A page visit, not a fetch from a page already open: a cross-origin redirect would break that call. */
    private function isPageVisit(Request $request): bool
    {
        if ($request->headers->has('X-Inertia')) {
            return true;
        }

        $mode = $request->headers->get('Sec-Fetch-Mode');

        return $mode === null ? ! $request->expectsJson() && ! $request->ajax() : $mode === 'navigate';
    }

    /** A browser says so in Sec-Fetch-Mode; a crawler that keeps cookies does not, and gets the plain 301. */
    private function isBrowser(Request $request): bool
    {
        return $request->headers->get('Sec-Fetch-Mode') === 'navigate' || $request->headers->has('X-Inertia');
    }

    private function send(Request $request, string $url, int $status): Response
    {
        return $request->headers->has('X-Inertia') ? Inertia::location($url) : redirect()->away($url, $status);
    }

    private function recallerName(): string
    {
        $guard = Auth::guard('web');

        return $guard instanceof SessionGuard ? $guard->getRecallerName() : 'remember_web';
    }
}
