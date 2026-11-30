<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ChatAttachment;
use App\Models\ChatParticipant;
use App\Services\ChatImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class ChatAttachmentController extends Controller
{
    public function __construct(
        private readonly ChatImageService $imageService
    ) {}

    /**
     * Show image via token (for local disk)
     */
    public function show(Request $request, string $token, string $file): Response
    {
        $attachment = ChatAttachment::where('access_token', $token)->first();

        if (($attachment === null)) {
            abort(404, 'Attachment not found');
        }

        // Check token expiration
        if ($attachment->isExpired()) {
            abort(403, 'Access token expired');
        }

        // Verify user has access to the thread (if authenticated)
        $user = $request->user();
        if ($user !== null) {
            $hasAccess = ChatParticipant::where('thread_id', $attachment->message?->thread_id)
                ->where('user_id', $user->id)
                ->exists();

            // Also allow access if the attachment belongs to the user
            if (! $hasAccess && $attachment->user_id !== $user->id) {
                // For now, allow access via token (public links)
                // Uncomment below to restrict to participants only:
                // abort(403, 'Unauthorized access');
            }
        }

        $isThumbnail = str_contains($file, '_thumb');
        $content = $this->imageService->getFileContent($attachment, $isThumbnail);

        if ((($content ?? '') === '')) {
            abort(404, 'File not found');
        }

        return response($content, 200)
            ->header('Content-Type', $attachment->mime_type)
            ->header('Content-Disposition', 'inline; filename="'.$attachment->original_name.'"')
            ->header('Cache-Control', 'private, max-age=3600');
    }

    /**
     * Download image
     */
    public function download(string $token): Response
    {
        $attachment = ChatAttachment::where('access_token', $token)->first();

        if (($attachment === null)) {
            abort(404);
        }

        $this->authorizeAccess($attachment);

        $content = $this->imageService->getFileContent($attachment, false);

        if ((($content ?? '') === '')) {
            abort(404);
        }

        return response($content, 200)
            ->header('Content-Type', $attachment->mime_type)
            ->header('Content-Disposition', 'attachment; filename="'.$attachment->original_name.'"');
    }

    /**
     * Refresh access token
     */
    public function refreshToken(string $id): JsonResponse
    {
        $attachment = ChatAttachment::findOrFail($id);
        $this->authorizeAccess($attachment);

        $attachment->regenerateAccessToken();

        return response()->json([
            'url' => $attachment->url,
            'thumbnail_url' => $attachment->thumbnail_url,
        ]);
    }

    private function authorizeAccess(ChatAttachment $attachment): void
    {
        $user = Auth::user();
        if (($user === null)) {
            abort(401);
        }

        $hasAccess = ChatParticipant::where('thread_id', $attachment->message?->thread_id)
            ->where('user_id', $user->id)
            ->exists();

        if (! $hasAccess && $attachment->user_id !== $user->id) {
            abort(403);
        }
    }
}
