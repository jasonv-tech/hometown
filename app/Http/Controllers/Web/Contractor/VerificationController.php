<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Actions\Contractors\SubmitVerificationDocumentAction;
use App\Actions\Contractors\WithdrawVerificationDocumentAction;
use App\Http\Controllers\Controller;
use App\Http\Support\VerificationFiles;
use App\Models\ContractorVerificationDocument;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Contractor-side identity verification surface. Handles the upload UI (drag-drop multi-file form) and exposes JSON
 * endpoints for status, upload, and withdraw. The heavy lifting + status transitions live in verification actions.
 */
final class VerificationController extends Controller
{
    public function __construct(
        private readonly SubmitVerificationDocumentAction $submitVerificationDocumentAction,
        private readonly WithdrawVerificationDocumentAction $withdrawVerificationDocumentAction, ) {}

    public function index(Request $request): JsonResponse|View
    {
        $user = $this->actor($request);

        $payload = [
            'verification_status' => $user->contractor_verification_status,
            'rejection_reason' => $user->verification_rejection_reason,
            'submitted_at' => $user->verification_submitted_at?->toIso8601String(),
            'reviewed_at' => $user->verification_reviewed_at?->toIso8601String(),
            'documents' => VerificationFiles::of($user, static fn (ContractorVerificationDocument $d): string => route('portal.contractor.verification.file', $d)),
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return view('web.portal.contractor.verification', $payload);
    }

    public function upload(Request $request): JsonResponse
    {
        Validator::validate($request->all(), [
            'type' => ['required', 'string', 'in:id_front,id_back,business_license,insurance,w9,other'],
            'file' => ['required', 'file', 'max:12288'],
        ]);

        $doc = $this->submitVerificationDocumentAction->execute(
            $this->actor($request),
            Typed::string($request->input('type')),
            Typed::upload($request->file('file')) ?? abort(422),
        );

        return response()->json([
            'success' => true,
            'document' => [
                'id' => $doc->id,
                'type' => $doc->type,
                'status' => $doc->status,
                'original_name' => $doc->original_name,
                'uploaded_at' => $doc->uploaded_at?->toIso8601String(),
                'preview_url' => route('portal.contractor.verification.file', $doc),
            ],
        ], 201);
    }

    public function preview(Request $request, ContractorVerificationDocument $document): StreamedResponse
    {
        abort_unless($document->user_id === $request->user()?->id, 403);

        return VerificationFiles::open($document);
    }

    public function destroy(Request $request, ContractorVerificationDocument $document): JsonResponse
    {
        $this->withdrawVerificationDocumentAction->execute($this->actor($request), $document);

        return response()->json(['success' => true]);
    }
}
