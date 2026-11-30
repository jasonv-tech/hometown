<?php

declare(strict_types=1);

namespace App\Actions\Contractors\Concerns;

use App\Mail\ContractorProfileChangeDecidedMail;
use App\Models\ContractorProfileChangeRequest;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** An admin's decision on a pending profile change: who may make it, and the email that tells the contractor. */
trait DecidesAProfileChange
{
    private function guardDecision(ContractorProfileChangeRequest $request, User $admin): void
    {
        if (! $admin->isAdmin()) {
            abort(403, 'Only admins can review profile change requests.');
        }

        if ($request->status !== ContractorProfileChangeRequest::STATUS_PENDING) {
            abort(422, 'This change request has already been resolved.');
        }
    }

    private function notifyContractorOfDecision(ContractorProfileChangeRequest $request): void
    {
        $contractor = $request->user;
        if (($contractor === null) || ($contractor->email === '')) {
            return;
        }

        try {
            Mail::to($contractor->email)->send(new ContractorProfileChangeDecidedMail($request));
        } catch (Throwable $throwable) {
            Log::warning('[ContractorProfileChange] contractor email failed', [
                'request_id' => $request->id,
                'error' => $throwable->getMessage(),
            ]);
        }
    }
}
