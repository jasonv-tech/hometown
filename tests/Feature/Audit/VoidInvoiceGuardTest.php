<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Actions\Invoices\VoidInvoiceAction;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class VoidInvoiceGuardTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    public function test_unpaid_invoice_voids(): void
    {
        $invoice = $this->makeInvoice(Invoice::STATUS_ISSUED);

        $result = resolve(VoidInvoiceAction::class)->execute($invoice);

        $this->assertSame(Invoice::STATUS_VOID, $result->status);
    }

    public function test_paid_invoice_cannot_be_voided(): void
    {
        $invoice = $this->makeInvoice(Invoice::STATUS_PAID);

        try {
            resolve(VoidInvoiceAction::class)->execute($invoice);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $validationException) {
            $this->assertArrayHasKey('invoice', $validationException->errors());
        }

        $this->assertSame(Invoice::STATUS_PAID, $invoice->refresh()->status);
    }

    public function test_voiding_an_already_void_invoice_is_a_noop(): void
    {
        $invoice = $this->makeInvoice(Invoice::STATUS_VOID);

        $result = resolve(VoidInvoiceAction::class)->execute($invoice);

        $this->assertSame(Invoice::STATUS_VOID, $result->status);
    }

    private function makeInvoice(string $status): Invoice
    {
        $this->seq++;
        $user = User::create([
            'first_name' => 'I',
            'last_name' => (string) $this->seq,
            'email' => 'i'.$this->seq.'@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $company = Company::create(['owner_id' => $user->id, 'name' => 'Co', 'is_active' => true]);

        return Invoice::create([
            'number' => 'INV-2026-'.str_pad((string) $this->seq, 4, '0', STR_PAD_LEFT),
            'user_id' => $user->id,
            'company_id' => $company->id,
            'amount' => 100,
            'status' => $status,
        ]);
    }
}
