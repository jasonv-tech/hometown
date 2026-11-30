<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Contracts\Entitlements\EntitlementResolverContract;
use App\Models\User;
use App\Support\Typed;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A portal panel the team switched off for the account is closed: its pages send the pro home, which says why, and
 * its API answers 403 with the reason. The paths of each panel are listed in config/capabilities.php.
 */
final readonly class EnsurePanelIsOn
{
    public function __construct(private EntitlementResolverContract $resolver) {}

    /** @param  Next  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        // The router matches the decoded path, so the check does too: /portal/contractor/%6Ceads is the Leads page.
        $panel = self::panelOf(rawurldecode($request->path()));
        if (! $user instanceof User || $panel === null || $this->resolver->has($user, $panel)) {
            return $next($request);
        }

        // By array, not dot path: the panel keys have a dot in them.
        $name = Typed::string(data_get(config()->array('capabilities.panels')[$panel] ?? [], 'label'));
        if ($request->expectsJson()) {
            return response()->json(['message' => "{$name} is off for your account. Ask Hometown to turn it on.", 'reason' => 'panel_off', 'panel' => $panel], 403);
        }

        // The portal's pages show no session flash: the shell reads the mark and says why (useClosedPanelNotice).
        return to_route('portal.contractor', ['panel_off' => $name]);
    }

    /** The panel that serves the path, or null for the parts every pro keeps: home, account, support. */
    public static function panelOf(string $path): ?string
    {
        foreach (config()->array('capabilities.panels') as $key => $panel) {
            foreach ((array) data_get($panel, 'paths', []) as $prefix) {
                $prefix = Typed::string($prefix);
                if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                    return Typed::string($key);
                }
            }
        }

        return null;
    }
}
