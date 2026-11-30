<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Models\ContractorVerificationDocument;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A contractor's verification files as the admin queue and the contractor's own page both show them. */
final class VerificationFiles
{
    /**
     * Newest first, each with the link that opens it on the page asking.
     *
     * @param  Closure(ContractorVerificationDocument): string  $previewUrl
     * @return array<int, array<string, mixed>>
     */
    public static function of(User $contractor, Closure $previewUrl): array
    {
        return $contractor->verificationDocuments()
            ->latest('uploaded_at')
            ->get()
            ->map(static fn (ContractorVerificationDocument $d): array => [
                'id' => $d->id,
                'type' => $d->type,
                'status' => $d->status,
                'original_name' => $d->original_name,
                'mime_type' => $d->mime_type,
                'size_bytes' => $d->size_bytes,
                'uploaded_at' => $d->uploaded_at?->toIso8601String(),
                'reviewed_at' => $d->reviewed_at?->toIso8601String(),
                'rejection_reason' => $d->rejection_reason,
                'preview_url' => $previewUrl($d),
            ])
            ->all();
    }

    /** The file itself, from whichever disk it was stored on; older uploads went to the public one. */
    public static function open(ContractorVerificationDocument $document): StreamedResponse
    {
        $disk = Storage::disk('local')->exists($document->file_path) ? 'local' : 'public';
        abort_unless(Storage::disk($disk)->exists($document->file_path), 404);

        return Storage::disk($disk)->response($document->file_path, $document->original_name);
    }
}
