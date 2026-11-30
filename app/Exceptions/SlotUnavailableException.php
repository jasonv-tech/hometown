<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * The requested time is already spoken for. Thrown inside the reschedule transaction so the whole move rolls back
 * together, the appointment, the released slot and the claimed one, rather than leaving a half-applied change behind
 * when the check fails.
 */
final class SlotUnavailableException extends RuntimeException {}
