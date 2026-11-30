<?php

declare(strict_types=1);

namespace App\Actions\Portal;

use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Services\AvailabilityService;
use App\Support\Timezone;

/** The next five days where the business is and whether each has working hours, by the rule Homie books by; */
final readonly class ReadWeekAheadAction
{
    public function __construct(private AvailabilityService $availability) {}

    /**
     * The next five days where the business is and whether each has working hours, by the rule Homie books by;
     * hours_set says whether the pro set their own or has the default.
     *
     * @return array{days: list<array{date: string, working: bool}>, hours_set: bool}
     */
    public function execute(Company $company): array
    {
        $today = today(Timezone::BUSINESS);
        $schedule = ProviderAvailability::weeklyRow($company->id);
        $days = array_map(fn (int $i): array => [
            'date' => $today->copy()->addDays($i)->toDateString(),
            'working' => $this->availability->windowsFor($company->id, $today->copy()->addDays($i)) !== [],
        ], range(0, 4));

        return ['days' => $days, 'hours_set' => $schedule instanceof ProviderAvailability && $schedule->is_active && ($schedule->slots ?? []) !== []];
    }
}
