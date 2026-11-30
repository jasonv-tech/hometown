<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Company;
use App\Services\GeoDistanceService;

class CompanyObserver
{
    public function saving(Company $company): void
    {
        if ($company->isDirty('zipcode') && (($company->zipcode ?? '') !== '')) {
            $geo = resolve(GeoDistanceService::class);
            $coords = $geo->getCoordinatesCached(($company->zipcode ?? ''));
            if ($coords !== null) {
                $company->latitude = $coords['lat'];
                $company->longitude = $coords['lng'];
            }
        }
    }
}
