<?php

declare(strict_types=1);

namespace App\Exceptions\Ai;

use RuntimeException;

/**
 * A call to the model was refused before it left, because its subject has
 * used its daily quota. `scope` says whose quota: user, session, ip, guests
 * or system.
 */
final class AiBudgetExceededException extends RuntimeException
{
    public function __construct(string $scope, int $limit)
    {
        parent::__construct("Daily AI quota reached ({$scope}: {$limit}).");
    }
}
