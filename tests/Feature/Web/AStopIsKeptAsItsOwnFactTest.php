<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\SmsMessage;
use App\Models\SmsOptOut;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * A STOP is its own record, by number and line. The STOPs sent before it are
 * read from the texts themselves: the last STOP or START from each number to
 * each line stands, and a STOP to one line says nothing about another.
 */
final class AStopIsKeptAsItsOwnFactTest extends TestCase
{
    use RefreshDatabase;

    private const string LINE = '+16015550100';

    private const string OTHER_LINE = '+16015550200';

    public function test_the_stops_already_sent_are_carried_over_to_their_own_line_only(): void
    {
        $text = fn (string $from, string $to, string $body, string $at): SmsMessage => SmsMessage::forceCreate([
            'from' => $from, 'to' => $to, 'body' => $body, 'direction' => 'inbound', 'status' => 'received',
            'created_at' => Date::parse($at), 'updated_at' => Date::parse($at),
        ]);
        // Texted STOP to one line, and only wrote to the other.
        $text('+16015550147', self::LINE, 'Stop ', '2026-09-01 10:00');
        $text('+16015550147', self::OTHER_LINE, 'Can you come Friday?', '2026-09-02 10:00');
        // STOP, then START a minute later: texts are on.
        $text('+16015550148', self::LINE, 'STOP', '2026-09-03 10:00');
        $text('+16015550148', self::LINE, 'START', '2026-09-03 10:01');
        // Back on, then off again: off.
        $text('+16015550149', self::LINE, 'YES', '2026-09-04 10:00');
        $text('+16015550149', self::LINE, 'unsubscribe', '2026-09-05 10:00');
        // A phone that sends STOP with a line break: the webhook read it as a STOP, and so does this.
        $text('+16015550151', self::LINE, "STOP\n", '2026-09-06 10:00');
        // What the line sent is not what the customer said.
        SmsMessage::create(['from' => self::LINE, 'to' => '+16015550150', 'body' => 'STOP', 'direction' => 'outbound', 'status' => 'sent']);

        Schema::drop('sms_opt_outs');
        $this->migrate('2026_09_26_000006_sms_opt_outs_are_their_own_record.php');
        // A second run, as after a deploy that stopped halfway, changes nothing.
        $this->migrate('2026_09_26_000006_sms_opt_outs_are_their_own_record.php');

        $this->assertEqualsCanonicalizing(
            [['+16015550147', self::LINE, '2026-09-01 10:00'], ['+16015550149', self::LINE, '2026-09-05 10:00'], ['+16015550151', self::LINE, '2026-09-06 10:00']],
            SmsOptOut::all()->map(fn (SmsOptOut $out): array => [$out->phone_e164, $out->line_e164, $out->opted_out_at->format('Y-m-d H:i')])->all(),
        );
    }
}
