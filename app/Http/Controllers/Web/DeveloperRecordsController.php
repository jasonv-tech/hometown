<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\Platform\DeleteTenantRecordsAction;
use App\Actions\Platform\ExportTenantRecordsAction;
use App\Http\Controllers\Controller;
use App\Models\Platform\ApiTenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The owner's copy and erasure of everything kept with the Records add-on: what their end customers may ask for. */
final class DeveloperRecordsController extends Controller
{
    public function export(Request $request, ExportTenantRecordsAction $export): StreamedResponse
    {
        return $export($this->tenant(), $this->actorId(), $request->ip());
    }

    public function destroy(Request $request, DeleteTenantRecordsAction $delete): JsonResponse
    {
        $tenant = $this->tenant();
        if ($request->string('confirm')->toString() !== $tenant->name) {
            throw ValidationException::withMessages(['confirm' => 'Type the account name, '.$tenant->name.', to delete every customer and record.']);
        }

        return response()->json(['deleted' => $delete($tenant, $this->actorId(), $request->ip())]);
    }

    private function tenant(): ApiTenant
    {
        return ApiTenant::query()->where('owner_user_id', Auth::id())->orderBy('id')->first() ?? abort(404);
    }

    private function actorId(): ?int
    {
        $id = Auth::id();

        return $id === null ? null : (int) $id;
    }
}
