<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use RuntimeException;

/** Stripe refused a tax id: not a valid number for the billing country. */
final class TaxIdRejected extends RuntimeException {}
