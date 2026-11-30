<?php

declare(strict_types=1);

use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A refund recorded by hand only marked its payment refunded, and the totals left that payment out. The totals now
 * count a refunded payment together with its negative refund row, as Stripe refunds are written, so each refund made by
 * hand before gets its row. More in docs/internal/audit/2026_09_26_000007_manual_refunds_have_their_own_row.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        $refunds = DB::table('payments')->where('payment_type', 'refund')->get(['payload']);
        $alreadyRowed = $refunds
            ->map(fn (object $row): mixed => data_get(json_decode(Typed::string($row->payload), true), 'refunded_payment_id'))
            ->filter()
            ->map(fn (mixed $id): int => Typed::int($id))
            ->flip();

        DB::table('payments')
            ->where('status', 'refunded')
            ->where('amount_cents', '>', 0)
            ->where(fn (Builder $q): Illuminate\Database\Query\Builder => $q->where('provider', '!=', 'stripe')->orWhereNull('provider')->orWhereNull('provider_payment_id'))
            ->orderBy('id')
            ->get()
            ->reject(fn (object $payment): bool => $alreadyRowed->has(Typed::int($payment->id)))
            ->each(function (object $payment): void {
                DB::table('payments')->insert([
                    'company_id' => $payment->company_id,
                    'customer_id' => $payment->customer_id,
                    'invoice_id' => $payment->invoice_id,
                    'quote_id' => $payment->quote_id,
                    'provider' => Typed::filled($payment->provider) ?? 'manual',
                    'amount_cents' => -Typed::int($payment->amount_cents),
                    'currency' => $payment->currency,
                    'status' => 'succeeded',
                    'payment_type' => 'refund',
                    // When it was marked refunded: the day the money went back.
                    'processed_at' => $payment->updated_at,
                    'payload' => json_encode(['refunded_payment_id' => $payment->id, 'recorded_from' => 'manual']),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        // The rows are money records; they stay.
    }
};
