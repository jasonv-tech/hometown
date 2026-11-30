<?php

declare(strict_types=1);

namespace App\Actions\Contractors;

use App\Models\User;
use App\Services\ContractorMatchability;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;

/** Newest first, everything a row reads loaded with the list. */
final readonly class ListApprovalQueueAction
{
    public function __construct(
        private ReadIdVerificationStatusAction $readIdVerificationStatusAction,
        private ContractorMatchability $matchability,
    ) {}

    /**
     * Newest first, everything a row reads loaded with the list.
     *
     * @return Collection<int, array{user: User, missing: list<string>, id: string}>
     */
    public function execute(?string $search = null): Collection
    {
        $query = User::awaitingApproval()
            ->with([
                // The pro's own businesses, never the admin one, with what a row reads of each.
                'companies' => static fn (QueryBuilder $c): QueryBuilder => $c->where('is_admin', false)
                    ->select('id', 'owner_id', 'is_admin', 'name', 'primary_specialty', 'zipcode', 'service_area', 'service_radius_km', 'business_phone', 'business_email', 'business_address', 'website', 'latitude', 'longitude'),
                'companies.specialtySubtypes:id,name',
                'companies.listings:id,company_id,title',
                'verificationDocuments:id,user_id,type,status',
            ]);

        if ($search !== null && $search !== '') {
            $query->where(fn (QueryBuilder $sub): QueryBuilder => $sub->where('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }

        return $query->latest()->get()->toBase()->map(fn (User $u): array => [
            'user' => $u,
            'missing' => $this->matchability->teamLabels($u),
            'id' => $this->readIdVerificationStatusAction->execute($u),
        ]);
    }
}
