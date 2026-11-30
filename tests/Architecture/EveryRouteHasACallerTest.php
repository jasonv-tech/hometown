<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\Architecture\Concerns\KnownExceptions;
use Tests\TestCase;

/** Every route has a caller: in the code, in the app, in the contract, or a known external caller (EXTERNAL). */
final class EveryRouteHasACallerTest extends TestCase
{
    use KnownExceptions;

    /** Routes called from outside the code, and who calls each one. */
    private const array EXTERNAL = [
        'auth/google/callback' => 'Google sign-in, as the OAuth redirect',
        'google-calendar/callback' => 'Google Calendar, as the OAuth redirect',
        'ics/{company}/{token}.ics' => 'Calendar apps subscribed to the feed',
        'robots.txt' => 'Search engines',
        'sitemap.xml' => 'Search engines, through robots.txt',
        'app/{path?}' => 'Links that open the mobile app',
        'api/webhooks/stripe' => 'Stripe Connect',
        'api/webhooks/stripe-billing' => 'Stripe Billing, for the Estimate API',
        'api/webhooks/stripe-thin' => "Stripe's event destination for meter alerts",
        'api/iap/revenuecat-webhook' => 'RevenueCat',
        'api/webhooks/apple' => 'App Store Server Notifications',
        'api/webhooks/telnyx' => 'Telnyx messaging',
        'api/webhooks/email/webhook' => 'Resend',
    ];

    private string $callers = '';

    /** @var list<string> */
    private array $appPaths = [];

    public function test_every_route_has_a_caller(): void
    {
        $this->callers = $this->sources(['resources/js', 'resources/views', 'app', 'config']);
        $lines = file(base_path('tests/Architecture/fixtures/app-endpoints.txt'));
        $this->appPaths = array_values(array_filter(array_map(trim(...), $lines === false ? [] : $lines), static fn (string $path): bool => $path !== ''));
        $contract = (string) File::get(public_path('openapi/v1.json'));

        $orphans = [];
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if ($this->isFramework($route) || $this->hasCaller($route, $contract)) {
                continue;
            }

            /** @var list<string> $methods */
            $methods = $route->methods();
            $orphans[] = implode('|', array_diff($methods, ['HEAD'])).' '.$route->uri();
        }

        $this->assertOnlyKnown('route-callers', $orphans);
    }

    private function hasCaller(RouteDefinition $route, string $contract): bool
    {
        $uri = $route->uri();
        if ($route->getDomain() !== null && $route->getDomain() === config('platform.host')) {
            return str_contains($contract, '"'.substr($uri, strlen('v1')).'"') || str_contains($contract, '"/'.ltrim(substr($uri, 2), '/').'"');
        }

        if (isset(self::EXTERNAL[$uri])) {
            return true;
        }

        if (str_starts_with($uri, 'api/') && $this->appCalls($uri)) {
            return true;
        }

        $name = $route->getName();
        if ($name !== null && (stripos($this->callers, "route('{$name}'") !== false || stripos($this->callers, "route(\"{$name}\"") !== false)) {
            return true;
        }

        return $this->pathIsCalled($uri);
    }

    private function appCalls(string $uri): bool
    {
        $pattern = '#^'.preg_replace('/\\\\\{[^}]+\\\\\}/', '[^/]+', preg_quote($uri, '#')).'$#';

        return array_any($this->appPaths, fn (string $path): bool => preg_match($pattern, str_replace('*', 'x', $path)) === 1);
    }

    private function pathIsCalled(string $uri): bool
    {
        $static = rtrim((string) preg_replace('/\{.*$/', '', $uri), '/');
        if ($static === '') {
            return true;
        }

        return preg_match('#[\'"`\s]/'.preg_quote($static, '#').'([/?\'"`$\s,;]|\$\{)#', $this->callers) === 1;
    }

    private function isFramework(RouteDefinition $route): bool
    {
        $action = $route->getActionName();

        return str_starts_with($action, 'Illuminate\\') || str_starts_with($action, 'Laravel\\') || preg_match('#^(up|sanctum/|storage/|_boost|_ignition|broadcasting/)#', $route->uri()) === 1;
    }

    /** @param list<string> $dirs */
    private function sources(array $dirs): string
    {
        $text = '';
        foreach ($dirs as $dir) {
            foreach (File::allFiles(base_path($dir)) as $file) {
                if (preg_match('/\.(php|tsx?)$/', $file->getFilename()) === 1) {
                    $text .= $file->getContents()."\n";
                }
            }
        }

        return $text;
    }
}
