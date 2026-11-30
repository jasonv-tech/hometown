<?php

declare(strict_types=1);

namespace App\Actions\Portal;

use App\Models\Company;
use App\Models\User;

/** The public page customers book from, once it is live. */
final readonly class ReadBookingUrlAction
{
    /** The public page customers book from, once it is live. */
    public function execute(Company $company, User $owner): ?string
    {
        return filled($company->public_slug) && $company->is_active && $owner->canAcceptPublicJobs() ? url('/b/'.$company->public_slug) : null;
    }
}
