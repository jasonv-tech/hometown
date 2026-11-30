<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Controller;
use App\Models\AppJob;
use App\Models\JobPhoto;
use App\Services\Crm\PhotoUploadService;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

/**
 * Job photos for the app. The upload pipeline already existed but only the admin portal could reach it, so photos taken
 * on a phone stayed on that phone , in a cache the OS is free to delete. Jobs are addressed by the device's client_id,
 * like the rest of the app's job sync.
 */
class AppJobPhotoController extends Controller
{
    public function __construct(private readonly PhotoUploadService $photos) {}

    public function index(Request $request, string $clientId): JsonResponse
    {
        $job = $this->ownedJob($request, $clientId);

        return response()->json(['data' => $this->photosFor($job)]);
    }

    public function store(Request $request, string $clientId): JsonResponse
    {
        Validator::validate($request->all(), [
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,heic', 'max:15360'],
            'kind' => ['nullable', 'string', 'in:before,during,after,issue,reference'],
            'caption' => ['nullable', 'string', 'max:500'],
        ]);

        $job = $this->ownedJob($request, $clientId);
        $photo = $this->photos->store(Typed::upload($request->file('file')) ?? abort(422), [
            'subject_type' => AppJob::class,
            'subject_id' => $job->id,
            'kind' => $request->input('kind', 'reference'),
            'caption' => $request->input('caption'),
            'uploaded_by_user_id' => $this->actor($request)->id,
        ]);

        return response()->json(['data' => $this->format($photo)], 201);
    }

    public function destroy(Request $request, string $clientId, int $photoId): JsonResponse
    {
        $job = $this->ownedJob($request, $clientId);
        $photo = JobPhoto::where('id', $photoId)
            ->where('subject_type', AppJob::class)
            ->where('subject_id', $job->id)
            ->firstOrFail();

        // Deleting the photo and leaving the showcase copy behind would outlive both the photo and its job.
        $photo->deleteWithFiles();

        return response()->json(['data' => ['id' => $photoId, 'deleted' => true]]);
    }

    private function ownedJob(Request $request, string $clientId): AppJob
    {
        return AppJob::where('user_id', $this->actor($request)->id)
            ->where('client_id', $clientId)
            ->firstOrFail();
    }

    /** @return array<int, array<string, mixed>> */
    private function photosFor(AppJob $job): array
    {
        return JobPhoto::where('subject_type', AppJob::class)
            ->where('subject_id', $job->id)
            ->orderBy('id')
            ->get()
            ->map(fn (JobPhoto $p): array => $this->format($p))
            ->all();
    }

    /** @return array<string, mixed> */
    private function format(JobPhoto $photo): array
    {
        return [
            'id' => $photo->id,
            'url' => $photo->url(),
            'thumb_url' => ($photo->thumb_path ?? '') !== '' ? Storage::disk($photo->disk)->url($photo->thumb_path ?? '') : $photo->url(),
            'kind' => $photo->kind?->value,
            'caption' => $photo->caption,
        ];
    }
}
