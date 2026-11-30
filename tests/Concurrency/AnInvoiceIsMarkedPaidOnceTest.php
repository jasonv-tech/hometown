<?php

declare(strict_types=1);

namespace Tests\Concurrency;

use App\Actions\Invoices\MarkInvoicePaidAction;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Throwable;

/**
 * "Mark paid" clicked twice, or in the panel and the portal at once. Each mark records the balance nobody recorded yet,
 * so two marks that both read the invoice unpaid would count the money twice. The invoice row is locked first: the
 * second waits, then finds it paid and records nothing.
 */
final class AnInvoiceIsMarkedPaidOnceTest extends ConcurrencyTestCase
{
    public function test_the_second_mark_waits_and_the_money_is_counted_once(): void
    {
        $pro = User::create([
            'first_name' => 'Dana', 'last_name' => 'Test', 'email' => uniqid('dana').'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'is_contractor' => true,
        ]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence', 'is_active' => true]);
        $invoice = Invoice::create([
            'number' => 'INV-2026-0001', 'company_id' => $company->id, 'user_id' => $pro->id, 'status' => Invoice::STATUS_ISSUED,
            'issued_at' => now()->subDays(3), 'subtotal' => 250, 'tax' => 0, 'total' => 250, 'amount' => 250, 'currency' => 'USD',
        ]);
        $mark = resolve(MarkInvoicePaidAction::class);
        $default = DB::getDefaultConnection();
        $secondWaited = null;

        // The second mark comes right after the first one has read the invoice.
        Event::listen(QueryExecuted::class, function (QueryExecuted $query) use ($mark, $invoice, $default, &$secondWaited): void {
            if ($secondWaited !== null || $query->connectionName !== $default || ! str_contains($query->sql, 'from `invoices`')) {
                return;
            }

            $secondWaited = false;

            DB::setDefaultConnection(self::OTHER);
            try {
                $mark->execute(Invoice::findOrFail($invoice->id));
            } catch (Throwable $throwable) {
                $secondWaited = $this->causedByConcurrencyError($throwable) ? true : throw $throwable;
            } finally {
                DB::setDefaultConnection($default);
            }
        });

        // Without the lock the second mark writes first, and the first one's write is refused.
        try {
            $mark->execute($invoice);
        } catch (Throwable $throwable) {
            $this->assertFalse($this->causedByConcurrencyError($throwable), 'the first mark was refused: '.$throwable->getMessage());
            throw $throwable;
        }

        $this->assertTrue($secondWaited, "the second mark walked in between the first one's read and its payment");
        $this->assertSame(Invoice::STATUS_PAID, $invoice->refresh()->status);
        $this->assertSame([25000], Payment::where('invoice_id', $invoice->id)->pluck('amount_cents')->map(fn (mixed $c): int => Typed::int($c))->all());

        // Once it is paid, marking it again records nothing.
        $mark->execute($this->reloaded($invoice));
        $this->assertSame(1, Payment::where('invoice_id', $invoice->id)->count());
    }
}
