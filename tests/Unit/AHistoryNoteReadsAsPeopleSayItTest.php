<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\AppointmentHistory;
use Tests\TestCase;

/**
 * A job's history in the panel read "Appointment created by AI assistant" for
 * 61 bookings in production, where newer ones say what Homie did.
 */
final class AHistoryNoteReadsAsPeopleSayItTest extends TestCase
{
    public function test_older_notes_read_as_the_new_ones_do(): void
    {
        $this->assertSame('Booked by Homie for the customer', $this->note('Appointment created by AI assistant'));
        $this->assertSame('Booked by Homie for the customer (restored + reassigned to Hometown)', $this->note('Appointment created by AI assistant (restored + reassigned to Hometown)'));
        $this->assertSame('Scheduled → Completed', $this->note('Status changed from scheduled to completed'));
        $this->assertSame('Appointment created manually by support after AI flow stalled (ticket #7).', $this->note('Appointment created manually by support after AI flow stalled (ticket #7).'));
    }

    private function note(string $note): ?string
    {
        return new AppointmentHistory(['note' => $note])->readableNote();
    }
}
