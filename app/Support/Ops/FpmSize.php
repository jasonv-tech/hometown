<?php

declare(strict_types=1);

namespace App\Support\Ops;

/**
 * How many PHP-FPM processes the host can hold (ADR-E1-07): what is left of the RAM after 2 GB for the system and the
 * workers, the InnoDB buffer pool and Redis's maxmemory, at 80 %, divided by the average RSS of one process; split
 * 60/30/10 between the site (www), the API (wf-api) and staging. More in docs/internal/audit/FpmSize.md.
 */
final class FpmSize
{
    private const int RESERVED_MB = 2048;

    private const float HEADROOM = 0.8;

    /**
     * @return array{total: int, www: int, api: int, staging: int}
     */
    public static function children(int $ramMb, int $innodbMb, int $redisMb, float $rssMb): array
    {
        $budgetMb = max(0, $ramMb - self::RESERVED_MB - $innodbMb - $redisMb) * self::HEADROOM;
        $total = max(3, (int) floor($budgetMb / max(1.0, $rssMb)));
        $www = max(1, (int) floor($total * 0.6));
        $api = max(1, (int) floor($total * 0.3));

        return [
            'total' => $total,
            'www' => $www,
            'api' => $api,
            'staging' => max(1, $total - $www - $api),
        ];
    }
}
