<?php

declare(strict_types=1);

namespace App\Actions\Portal;

use App\Actions\Portal\Concerns\ListsJobs;
use App\Models\Company;

final readonly class ListPastDueJobsAction
{
    use ListsJobs;

    /** @return list<array<string, mixed>> */
    public function execute(Company $company): array
    {
        return $this->rows($this->jobsOf($company->id)->toClose()->withWhoItIsFor()->todaysFirst()->limit(10)->get());
    }
}
