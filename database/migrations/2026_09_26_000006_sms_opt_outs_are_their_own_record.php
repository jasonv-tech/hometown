<?php

declare(strict_types=1);

use App\Support\Typed;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A number that texted STOP to a pro's line, kept as its own fact. It was read from customers.sms_opt_in, which is also
 * false for every customer a pro adds by hand: those customers were never answered, texted or reachable by text.
 * sms_opt_in stays what it is, consent to marketing.
 */
return new class extends Migration
{
    /** The words the Telnyx webhook reads as texts off, and as texts back on. */
    private const array OFF = ['STOP', 'UNSUBSCRIBE', 'CANCEL', 'END', 'QUIT'];

    private const array ON = ['START', 'UNSTOP', 'YES'];

    public function up(): void
    {
        if (! Schema::hasTable('sms_opt_outs')) {
            Schema::create('sms_opt_outs', function (Blueprint $table): void {
                $table->id();
                $table->string('phone_e164', 20);
                $table->string('line_e164', 20);
                $table->timestamp('opted_out_at');
                $table->timestamps();
                $table->unique(['phone_e164', 'line_e164']);
            });
        }

        if (! Schema::hasTable('sms_messages')) {
            return;
        }

        // Every STOP and START a line has received is in sms_messages, by number and line. The customers table can't
        // say which line a STOP went to: the webhook turned off every record with that phone, at every business. More
        // in docs/internal/audit/2026_09_26_000006_sms_opt_outs_are_their_own_record.md.
        $last = [];
        DB::table('sms_messages')
            ->where('direction', 'inbound')
            ->whereRaw('LENGTH(body) <= 32')->oldest()
            ->orderBy('id')
            ->get(['from', 'to', 'body', 'created_at'])
            ->filter(fn (object $text): bool => in_array(strtoupper(trim(Typed::string($text->body))), [...self::OFF, ...self::ON], true))
            ->each(function (object $text) use (&$last): void {
                $last[Typed::string($text->from).'|'.Typed::string($text->to)] = $text;
            });

        foreach ($last as $text) {
            if (! in_array(strtoupper(trim(Typed::string($text->body))), self::OFF, true)) {
                continue;
            }

            DB::table('sms_opt_outs')->insertOrIgnore([
                'phone_e164' => $text->from,
                'line_e164' => $text->to,
                'opted_out_at' => $text->created_at ?? now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_opt_outs');
    }
};
