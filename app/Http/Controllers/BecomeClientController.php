<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\Portal\PortalUserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** A pro adds a customer profile beside their business, to book other pros with the same account. */
final class BecomeClientController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $this->user($request);
        if (! $user->canBecomeClient()) {
            return to_route('portal.client')->with('info', 'You already have a customer profile.');
        }

        return view('web.portal.become-client', ['user' => PortalUserResource::of($user), 'profileContext' => $user->getProfileContext()]);
    }

    public function start(Request $request): JsonResponse
    {
        $user = $this->user($request);
        if (! $user->canBecomeClient()) {
            return response()->json(['error' => 'You already have a customer profile.'], 400);
        }

        $user->forceFill(['is_dual_profile' => true, 'active_profile' => 'client'])->save();

        return response()->json(['success' => true, 'redirect' => route('portal.client')]);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
