<?php

declare(strict_types=1);

namespace Tests\Feature\Contractor;

use App\Actions\Invoices\CreateInvoiceAction;
use App\Actions\Invoices\MarkInvoicePaidAction;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class InvoiceLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_then_mark_paid_flow(): void
    {
        [, $company, $client] = $this->seedActors();

        $invoice = resolve(CreateInvoiceAction::class)->execute([
            'user_id' => $client->id,
            'company_id' => $company->id,
            'items' => [
                ['description' => 'Lawn service', 'quantity' => 2, 'unit_price' => 75],
                ['description' => 'Hedge trim', 'quantity' => 1, 'unit_price' => 50],
            ],
        ]);

        $this->assertSame(Invoice::STATUS_ISSUED, $invoice->status);
        $this->assertEqualsWithDelta(200.00, (float) $invoice->total, 0.01);
        $this->assertCount(2, $invoice->items);
        $this->assertMatchesRegularExpression('/^INV-\d{4}-0001$/', $invoice->number);

        $paid = resolve(MarkInvoicePaidAction::class)->execute($invoice);
        $this->assertSame(Invoice::STATUS_PAID, $paid->status);
        $this->assertNotNull($paid->paid_at);

        // Marked paid by hand, it is money on the Payments page too, once.
        resolve(MarkInvoicePaidAction::class)->execute($this->reloaded($paid));
        $payment = Payment::where('invoice_id', $invoice->id)->sole();
        $this->assertSame(20000, $payment->amount_cents);
        $this->assertSame('manual', $payment->provider);
    }

    public function test_void_only_if_not_terminal(): void
    {
        [, $company, $client] = $this->seedActors();

        $invoice = resolve(CreateInvoiceAction::class)->execute([
            'user_id' => $client->id,
            'company_id' => $company->id,
            'items' => [['description' => 'Job', 'quantity' => 1, 'unit_price' => 99]],
        ]);

        resolve(MarkInvoicePaidAction::class)->execute($invoice);

        $this->assertFalse($invoice->refresh()->isPayable());
    }

    public function test_policy_blocks_other_company(): void
    {
        [$contractor, $company, $client] = $this->seedActors();
        $otherContractor = $this->makeUser(['is_contractor' => true]);

        $invoice = resolve(CreateInvoiceAction::class)->execute([
            'user_id' => $client->id,
            'company_id' => $company->id,
            'items' => [['description' => 'Job', 'quantity' => 1, 'unit_price' => 50]],
        ]);

        $this->assertTrue($contractor->can('view', $invoice));
        $this->assertFalse($otherContractor->can('view', $invoice));
    }

    /** @return array{0:User,1:Company,2:User} */
    private function seedActors(): array
    {
        $contractor = $this->makeUser(['is_contractor' => true]);
        $company = Company::create([
            'owner_id' => $contractor->id,
            'name' => 'Test Co',
            'service_radius_km' => 25,
        ]);
        $client = $this->makeUser(['is_contractor' => false]);

        return [$contractor, $company, $client];
    }

    /**
     * @param  array<string, bool>  $attrs
     */
    private function makeUser(array $attrs = []): User
    {
        static $seq = 0;
        $seq = Typed::int($seq) + 1;

        return User::create(array_merge([
            'first_name' => 'Test',
            'last_name' => 'User'.$seq,
            'email' => 'user'.$seq.'@example.test',
            'password' => bcrypt('password'),
            'language' => 'en',
            'timezone' => 'UTC',
            'country' => 'US',
            'is_active' => true,
            'is_contractor' => false,
            'active_profile' => 'client',
        ], $attrs));
    }
}
