<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Services\InternalLeakFilter;
use Override;
use Tests\TestCase;

/**
 * A customer must never get an internal note by text, such as "Customer chose the 9:00 AM slot, but explicit booking
 * confirmation is still required." That one is fixed at its source. More in
 * docs/internal/audit/InternalLeakFilterTest.md.
 */
final class InternalLeakFilterTest extends TestCase
{
    private InternalLeakFilter $filter;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->filter = new InternalLeakFilter;
    }

    public function test_it_catches_what_a_customer_must_never_read(): void
    {
        $leaks = [
            'Customer chose the 9:00 AM slot for the Exmark spindle swap, but explicit booking confirmation is still required.',
            'SYSTEM: Do not book anything on this turn.',
            'SYSTEM EVENT: Schedule blocked - awaiting explicit user confirmation',
            'The customer selected Friday.',
            'Setting action="schedule" now.',
            'intent: modify_existing, confidence 0.95',
            'The backend rejected the booking.',
            'I got a tool call error.',
            'Here is the JSON I built.',
            'Booking confirmation is still pending.',
            'El cliente eligió las 9:00 AM pero se requiere confirmación explícita.',
            'SISTEMA: no reserves nada en este turno.',
        ];

        foreach ($leaks as $text) {
            $this->assertTrue(
                $this->filter->leaks($text),
                "This would have reached a customer: \"{$text}\"",
            );
        }
    }

    /**
     * The half that keeps the filter honest. A contractor's real vocabulary is
     * full of words that look like ours: systems get flushed, units have back
     * ends, confirmations get sent. None of these may trip it.
     */
    public function test_it_leaves_a_real_reply_alone(): void
    {
        $legit = [
            'Perfect — 9:00 AM works for $120-$180 labor only. Please reply with exactly "confirm 9:00 AM" and I\'ll lock it in.',
            'Your booking confirmation is on its way.',
            "I'll flush your septic system and check the back end of the unit.",
            'Thanks! See you Friday at 9.',
            'We offer prompt service, and customer service is open until 5.',
            'That will be $150 for the two spindles.',
            'The customer service line is 228-555-0100.',
            'I can take a look at your AC system tomorrow morning.',
            '¡Perfecto! El viernes a las 9 entonces.',
            'Te confirmo en cuanto hable con el equipo.',
            '',
        ];

        foreach ($legit as $text) {
            $this->assertFalse(
                $this->filter->leaks($text),
                "This is a legitimate reply and must go out: \"{$text}\"",
            );
        }
    }

    /** Keep the assistant's own good sentences, drop only the leaking one. */
    public function test_it_keeps_the_sentences_worth_keeping(): void
    {
        $mixed = 'Perfect, 9:00 AM works for $120-$180 labor only. '
            .'Customer chose the 9:00 AM slot, but explicit booking confirmation is still required.';

        $out = $this->filter->redact($mixed);

        $this->assertSame('Perfect, 9:00 AM works for $120-$180 labor only.', $out);
        $this->assertFalse($this->filter->leaks($out));
    }

    /** Nothing salvageable returns empty, never half a sentence. */
    public function test_an_all_leak_reply_yields_nothing_rather_than_a_fragment(): void
    {
        $this->assertSame('', $this->filter->redact('SYSTEM: internal only. The backend rejected the booking.'));
    }

    /**
     * The last resort is a question on purpose: silence on an SMS thread is the
     * worse bug, and a question hands the turn back to the customer.
     */
    public function test_the_last_resort_asks_instead_of_going_silent(): void
    {
        foreach (['en', 'es'] as $lang) {
            $reply = $this->filter->neutralReply($lang);
            $this->assertNotSame('', $reply);
            $this->assertStringContainsString('?', $reply);
            $this->assertFalse($this->filter->leaks($reply));
        }
    }
}
