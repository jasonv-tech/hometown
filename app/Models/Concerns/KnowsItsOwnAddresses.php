<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Address;
use App\Models\Company;
use App\Support\OwnAddress;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Builder;

/**
 * Whether a street is the pro's own, on their profile or a company they own. Homie was once handed the pro's home as
 * company context and gave it back as a customer's address: what the customer says is theirs, never this.
 */
trait KnowsItsOwnAddresses
{
    public function ownsAddress(?string $line): bool
    {
        if (OwnAddress::street($line) === null) {
            return false;
        }

        // Profile rows are stored as 'User' as well as 'user' (see the morph map).
        $companies = Company::query()->where('owner_id', $this->id)->get(['id', 'address_id']);
        $own = Address::query()
            ->where(fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q
                ->where(fn (Builder $mine): \Illuminate\Contracts\Database\Query\Builder => $mine->where('addressable_id', $this->id)->whereIn('addressable_type', [$this->getMorphClass(), 'User']))
                ->orWhere(static fn (Builder $theirs): \Illuminate\Contracts\Database\Query\Builder => $theirs->whereIn('addressable_id', $companies->modelKeys())->whereIn('addressable_type', [(new Company)->getMorphClass(), 'Company']))
                ->orWhereIn('id', $companies->pluck('address_id')->filter()->all()))
            ->pluck('line1');

        return $own->contains(static fn (mixed $own): bool => is_string($own) && OwnAddress::same($own, $line));
    }

    /** @return list<string> the trades the pro sells, as seeded subtype names */
    public function offeredTrades(): array
    {
        $company = $this->companies()->where('is_admin', false)->first();

        return $company instanceof Company ? array_values(array_unique(array_filter(array_map(Typed::string(...), $company->specialtySubtypes->pluck('name')->all()), static fn (string $name): bool => $name !== ''))) : [];
    }
}
