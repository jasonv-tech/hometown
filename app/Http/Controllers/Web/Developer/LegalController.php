<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Developer;

use App\Actions\Platform\AcceptLegalTermsAction;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Developer\Concerns\ServesTheTenantOwner;
use App\Models\Platform\ApiTenant;
use App\Support\LegalTerms;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** The API Terms and the Data Processing Agreement from the portal: the version in force and the owner's acceptance. */
final class LegalController extends Controller
{
    use ServesTheTenantOwner;

    public function current(): JsonResponse
    {
        return response()->json($this->state($this->tenantOrFail()));
    }

    public function accept(Request $request, AcceptLegalTermsAction $accept): JsonResponse
    {
        $tenant = $this->tenantOrFail();
        Validator::validate($request->all(), ['accept' => ['accepted']], ['accept.accepted' => __('developer.terms_tick')]);
        $accept($tenant, (int) $this->actorId(), $request->ip());

        return response()->json($this->state($tenant->refresh()));
    }

    /** @return array<string, mixed> */
    private function state(ApiTenant $tenant): array
    {
        return [
            'version' => LegalTerms::current(),
            'accepted' => $tenant->acceptedCurrentTerms(),
            'accepted_version' => $tenant->terms_version,
            'accepted_at' => $tenant->terms_accepted_at?->toIso8601String(),
            'grace_ends_at' => LegalTerms::graceEndsAt()->toIso8601String(),
            'links' => LegalTerms::links(),
            // The privacy notice for Mexico is for accounts in Mexico only.
            'privacy_mx' => $tenant->country_code === 'MX',
        ];
    }
}
