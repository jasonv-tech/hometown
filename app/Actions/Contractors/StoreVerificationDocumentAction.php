<?php

declare(strict_types=1);

namespace App\Actions\Contractors;

use App\Models\ContractorVerificationDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/** Stores one uploaded verification file and creates its review row. */
final class StoreVerificationDocumentAction
{
    public const array ALLOWED_MIMES = [
        'image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif',
        'image/gif', 'image/bmp',
        'application/pdf',
    ];

    // 12 MB
    public const int MAX_BYTES = 12 * 1024 * 1024;

    /**
     * No role guard and no status change: the web contractor flow, the mobile KYC wizard (any signed-in account) and an
     * admin's upload all come through here. An admin's upload lands approved, since they checked the paper themselves.
     */
    public function execute(User $user, string $type, UploadedFile $file, ?User $admin = null): ContractorVerificationDocument
    {
        if ($file->getSize() > self::MAX_BYTES) {
            abort(422, 'Document is too large (12 MB max).');
        }

        if (! in_array($file->getMimeType(), self::ALLOWED_MIMES, true)) {
            abort(422, 'Unsupported file type. Use JPG, PNG, HEIC, WEBP, or PDF.');
        }

        $path = $file->storeAs(
            "verification/{$user->id}",
            Str::uuid().'.'.$file->getClientOriginalExtension(),
            'local',
        );

        return ContractorVerificationDocument::create([
            'user_id' => $user->id,
            'type' => $type,
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'status' => $admin instanceof User ? ContractorVerificationDocument::STATUS_APPROVED : ContractorVerificationDocument::STATUS_PENDING,
            'uploaded_at' => now(),
            'reviewed_at' => $admin instanceof User ? now() : null,
            'reviewed_by' => $admin?->id,
            'uploaded_by_admin_id' => $admin?->id,
        ]);
    }

    /** The first document moves an unverified contractor into the admins' queue. */
    public function queueForReview(User $contractor): void
    {
        if ($contractor->contractor_verification_status === User::CONTRACTOR_VERIFICATION_STATUS_UNVERIFIED) {
            $contractor->moveToVerificationStatus(User::CONTRACTOR_VERIFICATION_STATUS_UNDER_REVIEW);
            $contractor->forceFill(['verification_submitted_at' => now()])->save();
        }
    }
}
