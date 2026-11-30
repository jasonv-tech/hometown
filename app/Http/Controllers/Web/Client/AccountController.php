<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Client;

use App\Http\Controllers\Controller;
use App\Services\ProfileCompletenessService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Account manager for client users. Mirrors the data shape the React page expects: profile (first/last/phone/email),
 * saved addresses, password. Contractor-only concepts (companies, specialties, skills, equipment) are intentionally
 * absent, those users go through `PortalController::accountManager`.
 */
final class AccountController extends Controller
{
    public function __construct(private readonly ProfileCompletenessService $completeness) {}

    public function index(Request $request): View
    {
        $user = $this->actor($request);
        $addresses = $user->addresses()->orderByDesc('is_default')->orderBy('id')->get();

        return view('web.portal.client.account', [
            'addresses' => $addresses,
            'completeness' => $this->completeness->projectFor($user),
            'focus' => $request->string('focus', '')->toString(),
        ]);
    }
}
