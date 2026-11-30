<?php

declare(strict_types=1);

namespace App\Actions\Reports;

use DateTimeInterface;

/** How far the jobs in the window got: booked, started, done or cancelled. */
final readonly class ReadConversionFunnelAction
{
    public function __construct(private CountJobsByStatusAction $jobsByStatus) {}

    /** @return array{scheduled: int, in_progress: int, completed: int, cancelled: int} */
    public function execute(int $companyId, DateTimeInterface $from, DateTimeInterface $to): array
    {
        $counts = $this->jobsByStatus->execute($companyId, $from, $to);

        return [
            // Booked and not finished, whether its day has come or passed.
            'scheduled' => ($counts['scheduled'] ?? 0) + ($counts['past_due'] ?? 0) + ($counts['on_route'] ?? 0) + ($counts['arrived'] ?? 0),
            'in_progress' => $counts['in_progress'] ?? 0,
            'completed' => $counts['completed'] ?? 0,
            'cancelled' => $counts['cancelled'] ?? 0,
        ];
    }
}
