<?php

declare(strict_types=1);

namespace App\Contracts\Pricing;

/**
 * Fills the task-rate table the pricing engine reads.
 *
 * @api the open edition implements it too (intelligence-stub)
 */
interface TaskRateSeedContract
{
    public function seed(): void;
}
