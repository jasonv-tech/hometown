<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Contracts\Entitlements\EntitlementResolverContract;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `entitled:receipt.parse`: the app route is open when the account may use that feature. A feature its plan lacks
 * answers the 403 the app turns into its paywall; one the team switched off says so instead, since buying would not
 * open it.
 */
final readonly class EnsureEntitled
{
    public function __construct(private EntitlementResolverContract $resolver) {}

    /** @param  Next  $next */
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $user = $request->user();
        if ($user instanceof User && $this->resolver->has($user, $feature)) {
            return $next($request);
        }

        $switchedOff = $user instanceof User && in_array($feature, $this->resolver->planFeaturesFor($user), true);

        return response()->json($switchedOff
            ? ['error' => 'feature_off', 'message' => 'This is off for your account. Ask Hometown to turn it on.']
            : ['error' => 'subscription_required'], 403);
    }
}
