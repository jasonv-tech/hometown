<?php

declare(strict_types=1);

namespace App\Actions\Contractors;

use App\Actions\Contractors\Concerns\DecidesAProfileChange;
use App\Models\Company;
use App\Models\ContractorProfileChangeRequest;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** An admin's yes to a pending profile change: the queued values are written to what they change. */
final class ApproveProfileChangeAction
{
    use DecidesAProfileChange;

    /**
     * Re-reads the target under a lock, writes the queued values and marks the request applied. When the contractor
     * edited the same field again in the meantime, the queued value wins: it is what the admin approved.
     */
    public function execute(ContractorProfileChangeRequest $request, User $admin): void
    {
        $this->guardDecision($request, $admin);

        DB::transaction(function () use ($request, $admin): void {
            $target = $this->lockedTarget($request);
            $update = [];
            foreach ((array) $request->field_diffs as $field => $diff) {
                $update[(string) $field] = data_get($diff, 'to');
            }

            if ($update !== []) {
                $target->fill($update)->save();
            }

            $request->forceFill([
                'status' => ContractorProfileChangeRequest::STATUS_APPROVED,
                'reviewed_at' => now(),
                'reviewed_by' => $admin->id,
                'applied_at' => now(),
            ])->save();
        });

        $this->notifyContractorOfDecision($request->refresh());
    }

    private function lockedTarget(ContractorProfileChangeRequest $request): Company|User|Listing
    {
        return match ($request->target_table) {
            'companies' => Company::query()->lockForUpdate()->findOrFail($request->target_id),
            'users' => User::query()->lockForUpdate()->findOrFail($request->target_id),
            'listings' => Listing::query()->lockForUpdate()->findOrFail($request->target_id),
            default => abort(422, "Unsupported target table: {$request->target_table}"),
        };
    }
}
