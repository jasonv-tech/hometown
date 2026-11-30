<?php

declare(strict_types=1);

namespace App\Actions\Crm\Concerns;

use App\Models\Customer;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;

/** Looks a customer up in one pro's records by the contact they gave. */
trait FindsTheProsCustomer
{
    /** The pro's record with this email, or else this phone. */
    private function recordWith(int $companyId, ?string $email, ?string $phone, bool $withTrashed = false): ?Customer
    {
        foreach (['email' => $email, 'phone_e164' => $phone] as $column => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $record = Customer::query()
                ->when($withTrashed, fn (QueryBuilder $q): QueryBuilder => $q->withTrashed())
                ->where('company_id', $companyId)
                ->where($column, $value)
                ->first();
            if ($record !== null) {
                return $record;
            }
        }

        return null;
    }
}
