<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Exceptions\Domain\DomainException;

/**
 * The move is not allowed, for a reason the caller can read. Distinct from {@see SlotUnavailableException}: this one is
 * about the appointment's own state, already finished, or out of reschedules, not about who else is on the calendar.
 * More in docs/internal/audit/RescheduleRefusedException.md.
 */
final class RescheduleRefusedException extends DomainException {}
