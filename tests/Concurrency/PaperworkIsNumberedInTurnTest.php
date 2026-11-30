<?php

declare(strict_types=1);

namespace Tests\Concurrency;

use App\Actions\Invoices\CreateInvoiceAction;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use App\Support\Timezone;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * A pro sends two invoices at once, the first two of the year. Each reads the numbers used so far and takes the next.
 * Locking only those numbers locks nothing when there are none: both take 0001 and deadlock on the insert, and one of
 * them gets an error. The business's row is locked first, so the second waits there and then takes 0002.
 */
final class PaperworkIsNumberedInTurnTest extends ConcurrencyTestCase
{
    public function test_the_second_invoice_waits_on_the_business_and_takes_the_next_number(): void
    {
        $company = Company::create(['owner_id' => $this->person('Dana', pro: true)->id, 'name' => 'Whitfield Fence', 'is_active' => true]);
        $customer = $this->person('Maria');
        $create = resolve(CreateInvoiceAction::class);
        $invoice = fn (): array => ['company_id' => $company->id, 'user_id' => $customer->id, 'items' => [['description' => 'Gate repair', 'quantity' => 1, 'unit_price' => 250]]];
        $default = DB::getDefaultConnection();
        $heldAt = null;

        // The second invoice starts right after the first one has read the numbers used this year.
        Event::listen(QueryExecuted::class, function (QueryExecuted $query) use ($create, $invoice, $default, &$heldAt): void {
            if ($heldAt !== null || $query->connectionName !== $default || ! str_contains($query->sql, 'from `invoices`')) {
                return;
            }

            $heldAt = '';

            DB::setDefaultConnection(self::OTHER);
            try {
                $create->execute($invoice());
            } catch (QueryException $queryException) {
                $heldAt = $this->causedByConcurrencyError($queryException) ? $queryException->getSql() : throw $queryException;
            } finally {
                DB::setDefaultConnection($default);
            }
        });

        $first = $create->execute($invoice());

        $year = now(Timezone::BUSINESS)->format('Y');
        $this->assertStringContainsString('from `companies`', (string) $heldAt, 'the second invoice was not held at the business');
        $this->assertSame(["INV-{$year}-0001"], Invoice::where('company_id', $company->id)->pluck('number')->all());
        $this->assertSame("INV-{$year}-0001", $first->number);
        // Its turn over, the second takes the next number.
        $this->assertSame("INV-{$year}-0002", $create->execute($invoice())->number);
    }

    private function person(string $name, bool $pro = false): User
    {
        return User::create([
            'first_name' => $name, 'last_name' => 'Test', 'email' => uniqid(strtolower($name)).'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'is_contractor' => $pro,
        ]);
    }
}
