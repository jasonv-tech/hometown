<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Controller;
use App\Models\AppReceipt;
use App\Models\JobPhoto;
use App\Services\Crm\PhotoUploadService;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * The photo of a receipt. Receipt metadata (vendor, total, category) already synced while the image stayed on the
 * phone, which left the deduction without its proof: a new phone restored the numbers and nothing to back them up. A
 * receipt has exactly one photo, so uploading again replaces the previous one.
 */
class AppReceiptPhotoController extends Controller
{
    public function __construct(private readonly PhotoUploadService $photos) {}

    public function store(Request $request, string $clientId): JsonResponse
    {
        Validator::validate($request->all(), [
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,heic', 'max:15360'],
        ]);

        $receipt = $this->ownedReceipt($request, $clientId);
        $this->deletePhotosFor($receipt);

        $photo = $this->photos->store(Typed::upload($request->file('file')) ?? abort(422), [
            'subject_type' => AppReceipt::class,
            'subject_id' => $receipt->id,
            'kind' => 'reference',
            'uploaded_by_user_id' => $this->actor($request)->id,
        ]);

        return response()->json(['data' => $this->format($photo)], 201);
    }

    public function destroy(Request $request, string $clientId): JsonResponse
    {
        $this->deletePhotosFor($this->ownedReceipt($request, $clientId));

        return response()->json(['data' => ['client_id' => $clientId, 'deleted' => true]]);
    }

    private function ownedReceipt(Request $request, string $clientId): AppReceipt
    {
        return AppReceipt::where('user_id', $this->actor($request)->id)
            ->where('client_id', $clientId)
            ->firstOrFail();
    }

    private function deletePhotosFor(AppReceipt $receipt): void
    {
        $existing = JobPhoto::where('subject_type', AppReceipt::class)
            ->where('subject_id', $receipt->id)
            ->get();

        foreach ($existing as $photo) {
            $photo->deleteWithFiles();
        }
    }

    /** @return array<string, mixed> */
    private function format(JobPhoto $photo): array
    {
        return ['id' => $photo->id, 'url' => $photo->url()];
    }
}
