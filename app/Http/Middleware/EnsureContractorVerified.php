<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Typed;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verification gate for the "social" surface of the contractor portal. More in
 * docs/internal/audit/EnsureContractorVerified.md.
 */
final class EnsureContractorVerified
{
    /** @param  Next  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Skip the gate entirely for non-contractors and verified contractors.
        if (! $user instanceof User || $user->is_contractor !== true || $user->isVerifiedContractor()) {
            return $next($request);
        }

        $message = str_starts_with(Typed::string($user->language, 'en'), 'es')
            ? 'Verifica tu identidad para desbloquear esta función. Tu CRM sigue disponible mientras tanto.'
            : 'Verify your identity to unlock this feature. Your own CRM stays open in the meantime.';

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message' => $message,
                'reason' => 'unverified_contractor',
                'verification_url' => '/portal/contractor/verification',
                'verification_status' => $user->contractor_verification_status,
            ], 403);
        }

        return redirect('/portal/contractor/verification')
            ->with('warning', $message);
    }
}
