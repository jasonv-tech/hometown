<?php

declare(strict_types=1);

namespace App\Actions\Contractors;

use App\Mail\ContractorProfileChangeRequestedMail;
use App\Models\ContractorProfileChangeRequest;
use App\Models\User;
use App\Support\TeamInbox;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Apply or queue an update against $target. If the actor is a verified */
final class RequestProfileChangeAction
{
    /**
     * Map of `target_table => [criticalField,...]`. Edit this constant to expand the list, controllers automatically
     * pick it up.
     */
    public const array CRITICAL_FIELDS = [
        'companies' => ['name', 'primary_specialty', 'hourly_rate', 'service_area', 'zipcode'],
        'users' => ['first_name', 'last_name'],
        'listings' => ['title'],
    ];

    /**
     * Apply or queue an update against $target. If the actor is a verified
     * contractor and any critical field changed, queue the diff and leave
     * the record untouched. Otherwise apply immediately.
     *
     * @param  array<string,mixed>  $data  Validated attributes to set.
     * @return array{ applied: bool, queued: bool, request_id: ?int }
     */
    public function execute(User $actor, Model $target, array $data): array
    {
        $table = $target->getTable();
        $criticalFields = self::CRITICAL_FIELDS[$table] ?? [];

        // Compute the diff (old → new) only for fields present in $data.
        $diff = [];
        foreach ($data as $field => $newValue) {
            $oldValue = $target->getOriginal($field) ?? $target->getAttribute($field);
            if (Typed::string($oldValue) !== Typed::string($newValue)) {
                $diff[$field] = ['from' => $oldValue, 'to' => $newValue];
            }
        }

        // Nothing changed, short-circuit.
        if ($diff === []) {
            return ['applied' => true, 'queued' => false, 'request_id' => null];
        }

        $criticalDiff = array_intersect_key($diff, array_flip($criticalFields));
        $nonCriticalDiff = array_diff_key($diff, $criticalDiff);

        $shouldQueueCriticalDiff = $criticalDiff !== []
            && $actor->is_contractor === true
            && $actor->isVerifiedContractor();

        // Apply non-critical changes (or all changes for non-verified
        // contractors who shouldn't trigger the queue yet).
        if (! $shouldQueueCriticalDiff) {
            $target->fill($data)->save();

            return ['applied' => true, 'queued' => false, 'request_id' => null];
        }

        // Apply non-critical fields immediately, queue the critical ones.
        if ($nonCriticalDiff !== []) {
            $partial = array_intersect_key($data, array_flip(array_keys($nonCriticalDiff)));
            $target->fill($partial)->save();
        }

        $request = ContractorProfileChangeRequest::create([
            'user_id' => $actor->id,
            'target_table' => $table,
            'target_id' => $target->getKey(),
            'field_diffs' => $criticalDiff,
            'status' => ContractorProfileChangeRequest::STATUS_PENDING,
            'requested_at' => now(),
        ]);

        $this->notifyAdminsOfChangeRequest($actor, $request);

        return [
            'applied' => $nonCriticalDiff !== [],
            'queued' => true,
            'request_id' => $request->id,
        ];
    }

    private function notifyAdminsOfChangeRequest(User $contractor, ContractorProfileChangeRequest $request): void
    {
        // De-dup by lowercased email and skip notifying the contractor themselves (some admins are also contractors,
        // they don't need to email themselves).
        $contractorEmail = strtolower((string) $contractor->email);
        $recipients = collect(TeamInbox::addresses())
            ->map(fn (string $e): string => strtolower($e))
            ->unique()
            ->reject(fn (string $e): bool => $e === $contractorEmail)
            ->values();

        foreach ($recipients as $to) {
            try {
                Mail::to($to)->send(new ContractorProfileChangeRequestedMail($contractor, $request));
            } catch (Throwable $e) {
                Log::warning('[ContractorProfileChange] admin email failed', [
                    'contractor_id' => $contractor->id,
                    'request_id' => $request->id,
                    'recipient' => $to,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
