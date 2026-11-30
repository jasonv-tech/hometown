<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Http\Controllers\Controller;
use App\Http\Resources\Portal\PortalUserResource;
use App\Http\Support\ServiceRequestForm;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** /portal/contractor/service-requests: ask Hometown to price a service it does not yet, and see the answers. */
final class ServiceRequestPageController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('web.portal.page', [
            'page' => 'contractor-service-request', 'portal' => 'contractor', 'title' => 'Add a service',
            'user' => $user instanceof User ? PortalUserResource::of($user) : null,
            'props' => $user instanceof User ? ServiceRequestForm::for($user) : [],
        ]);
    }
}
