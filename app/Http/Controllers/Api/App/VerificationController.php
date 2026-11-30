<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Actions\Contractors\StoreVerificationDocumentAction;
use App\Http\Controllers\Controller;
use App\Models\ContractorVerificationDocument;
use App\Models\User;
use App\Models\UsLocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Tier 2 verification (docs/05 + S-16). Stores the submitted ID/selfie/portfolio photos and flips the contractor into
 * the existing admin review queue (`contractor_verification_status = under_review`). Approval + Telnyx provisioning
 * stay in the existing web admin flow.
 */
class VerificationController extends Controller
{
    public function __construct(
        private readonly StoreVerificationDocumentAction $storeVerificationDocumentAction, ) {}

    public function status(Request $request): JsonResponse
    {
        $user = $this->actor($request);

        return response()->json([
            'data' => [
                'status' => $user->contractor_verification_status,
                'submitted_at' => $user->verification_submitted_at?->toIso8601String(),
                'rejection_reason' => $user->verification_rejection_reason,
            ],
        ]);
    }

    public function submit(Request $request): JsonResponse
    {
        Validator::validate($request->all(), [
            'business_name' => ['required', 'string', 'max:190'],
            'ein' => ['nullable', 'string', 'max:32'],
            // Required + 5 digits: an empty/garbage ZIP would otherwise sail through to
            // review, leaving the contractor un-geocoded and invisible.
            'service_area_zip' => ['required', 'regex:/^\d{5}$/'],
            'service_radius_mi' => ['nullable', 'integer'],
            'id_front' => ['required', 'image', 'max:12288'],
            'id_back' => ['nullable', 'image', 'max:12288'],
            'selfie' => ['required', 'image', 'max:12288'],
            'portfolio' => ['nullable', 'array', 'max:5'],
            'portfolio.*' => ['image', 'max:12288'],
            'agreed' => ['accepted'],
        ]);

        $user = $this->actor($request);
        // Persist as ContractorVerificationDocument rows so the uploads land in the admin review queue (files alone are
        // invisible to admins). Atomic: a file rejected mid-batch must not leave earlier documents queued for review
        // (retries were creating duplicate rows).
        $types = [
            'id_front' => ContractorVerificationDocument::TYPE_ID_FRONT,
            'id_back' => ContractorVerificationDocument::TYPE_ID_BACK,
            'selfie' => ContractorVerificationDocument::TYPE_SELFIE,
        ];
        DB::transaction(function () use ($request, $user, $types): void {
            foreach ($types as $field => $type) {
                $file = $request->file($field);
                if ($file instanceof UploadedFile) {
                    $this->storeVerificationDocumentAction->execute($user, $type, $file);
                }
            }

            foreach (Arr::wrap($request->file('portfolio')) as $photo) {
                $this->storeVerificationDocumentAction->execute($user, ContractorVerificationDocument::TYPE_PORTFOLIO, $photo);
            }
        });

        $this->saveServiceArea($user, $request);

        $user->forceFill([
            'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_UNDER_REVIEW,
            'verification_submitted_at' => now(),
        ])->save();

        return response()->json([
            'data' => ['status' => $user->contractor_verification_status],
        ], 201);
    }

    /** The business's service area: its ZIP, radius and coordinates. */
    private function saveServiceArea(User $user, Request $request): void
    {
        // The business details are saved onto the company, so the ZIP reaches company.zipcode, and the ZIP is geocoded
        // so the contractor is matchable the moment they're approved instead of being a verified ghost.
        $company = $user->company()->firstOrCreate(
            ['owner_id' => $user->id],
            ['name' => '', 'is_admin' => false],
        );
        $zip = $request->string('service_area_zip')->toString();
        $attrs = [
            'name' => $request->string('business_name')->toString(),
            'zipcode' => $zip,
            'service_area' => $zip,
        ];
        if ($request->filled('service_radius_mi')) {
            $attrs['service_radius_km'] = round(($request->integer('service_radius_mi')) * 1.60934, 1);
        }

        $loc = UsLocation::where('zipcode', $zip)->first();
        if ($loc !== null) {
            $attrs['latitude'] = $loc->latitude;
            $attrs['longitude'] = $loc->longitude;
        }

        $company->update($attrs);
    }
}
