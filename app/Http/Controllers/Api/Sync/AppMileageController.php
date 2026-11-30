<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Sync;

use App\Http\Controllers\Api\Sync\Concerns\ServesAnOfflineList;
use App\Http\Controllers\Controller;
use App\Models\AppMileageLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sync endpoints for the mobile app's offline mileage list. Same contract as
 * {@see AppJobController}: last-write-wins push keyed on the device's stable
 * client_id. Without it the app's outbox pushes these into a 404.
 */
class AppMileageController extends Controller
{
    use ServesAnOfflineList;

    public function store(Request $request): JsonResponse
    {
        return $this->createOnce($request, 'mileage.create', AppMileageLog::query(), fn (): array => $this->validateData($request));
    }

    /** @return array<string, mixed> the trip's fields the app may write */
    private function validateData(Request $request): array
    {
        return self::stamped($this->validInput($request, [
            ...self::OWN_IDS,
            'miles' => ['required', 'numeric'],
            'started_at' => ['nullable', 'date'],
            'ended_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'purpose' => ['nullable', 'string', 'max:190'],
            'updated_at_ms' => ['nullable', 'integer'],
        ]));
    }
}
