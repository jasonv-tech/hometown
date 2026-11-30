<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Http\Controllers\Controller;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

final class CompanyLogoController extends Controller
{
    /**
     * Store a freshly uploaded logo on the public disk and persist the
     * relative URL on the contractor's company row.
     */
    public function store(Request $request): JsonResponse
    {
        Validator::validate($request->all(), [
            'logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
        ]);

        $user = $request->user();
        $company = $user?->companies()->first();
        abort_unless($company !== null, 403, 'Company required before uploading a logo.');

        // Wipe the previous logo if it lived on the public disk.
        if ((($company->logo_url ?? '') !== '') && str_starts_with(($company->logo_url ?? ''), '/storage/')) {
            $old = substr(($company->logo_url ?? ''), strlen('/storage/'));
            Storage::disk('public')->delete($old);
        }

        $logo = Typed::upload($request->file('logo')) ?? abort(422);
        $filename = 'company-logos/'.Str::ulid().'.'.$logo->getClientOriginalExtension();
        $path = $logo->storeAs('', $filename, 'public');

        $url = '/storage/'.$path;
        $company->logo_url = $url;
        $company->save();

        return response()->json(['success' => true, 'logo_url' => $url]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();
        $company = $user?->companies()->first();
        abort_unless($company !== null, 403);

        if ((($company->logo_url ?? '') !== '') && str_starts_with(($company->logo_url ?? ''), '/storage/')) {
            Storage::disk('public')->delete(substr(($company->logo_url ?? ''), strlen('/storage/')));
        }

        $company->logo_url = null;
        $company->save();

        return response()->json(['success' => true]);
    }
}
