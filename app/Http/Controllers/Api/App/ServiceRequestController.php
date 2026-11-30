<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Actions\Catalog\RequestServiceAction;
use App\Http\Controllers\Controller;
use App\Http\Support\ServiceRequestForm;
use App\Models\User;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** /api/app/service-requests: a pro proposes a service Hometown does not price yet, and reads its answer (Enable a Service). */
final class ServiceRequestController extends Controller
{
    /** The form's choices and the pro's own requests, for the app's "Propose a service". */
    public function index(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        abort_unless($user->is_contractor === true, 403);

        return response()->json(['data' => ServiceRequestForm::for($user)]);
    }

    public function store(Request $request, RequestServiceAction $ask): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && (bool) $user->is_contractor, 403);
        $data = ValidInput::of($request->all(), [
            'proposed_name' => ['required', 'string', 'max:120'], 'specialty_slug' => ['required', 'string', 'exists:specialties,slug'],
            'unit' => ['required', 'in:each,linear_foot,sq_ft,room,hour,job'], 'regions' => ['required', 'array', 'min:1', 'max:10'], 'regions.*' => ['string', 'exists:pricing_regions,code'],
        ]);
        $made = $ask->execute($user, Typed::string($data['proposed_name'] ?? null), Typed::string($data['specialty_slug'] ?? null), Typed::string($data['unit'] ?? null), array_values(array_filter(Typed::list($data['regions'] ?? null), is_string(...))));

        return response()->json(['data' => ['id' => $made->public_id, 'status' => $made->status]], 201);
    }
}
