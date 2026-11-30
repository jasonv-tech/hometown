<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ContractorWebIdorTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    public function test_quote_store_rejects_customer_of_another_company(): void
    {
        [$contractor] = $this->makeContractorWithCompany();
        $foreignCustomer = Customer::create([
            'company_id' => $this->otherCompany()->id,
            'first_name' => 'Victim',
            'lifecycle_stage' => 'lead',
        ]);

        $this->actingAs($contractor)
            ->postJson('/portal/contractor/api/quotes', $this->quotePayload(['customer_id' => $foreignCustomer->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('customer_id');

        $this->assertSame(0, Quote::count());
    }

    public function test_quote_store_rejects_soft_deleted_own_customer(): void
    {
        [$contractor, $company] = $this->makeContractorWithCompany();
        $customer = Customer::create([
            'company_id' => $company->id,
            'first_name' => 'Gone',
            'lifecycle_stage' => 'lead',
        ]);
        $customer->delete();

        $this->actingAs($contractor)
            ->postJson('/portal/contractor/api/quotes', $this->quotePayload(['customer_id' => $customer->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('customer_id');
    }

    public function test_quote_store_accepts_own_customer(): void
    {
        [$contractor, $company] = $this->makeContractorWithCompany();
        $customer = Customer::create([
            'company_id' => $company->id,
            'first_name' => 'Mine',
            'lifecycle_stage' => 'lead',
        ]);

        $this->actingAs($contractor)
            ->postJson('/portal/contractor/api/quotes', $this->quotePayload(['customer_id' => $customer->id]))
            ->assertStatus(201);

        $this->assertSame($customer->id, Quote::firstOrFail()->customer_id);
    }

    public function test_quote_store_still_creates_customer_from_name_and_email(): void
    {
        [$contractor, $company] = $this->makeContractorWithCompany();

        $this->actingAs($contractor)
            ->postJson('/portal/contractor/api/quotes', $this->quotePayload([
                'customer_name' => 'New Person',
                'customer_email' => 'new.person@example.test',
            ]))
            ->assertStatus(201);

        $this->assertDatabaseHas('customers', ['company_id' => $company->id, 'email' => 'new.person@example.test']);
        $this->assertNotNull(Quote::firstOrFail()->customer_id);
    }

    public function test_quote_store_forbidden_without_company(): void
    {
        $contractor = $this->makeUser(['is_contractor' => true, 'active_profile' => 'contractor']);

        $this->actingAs($contractor)
            ->postJson('/portal/contractor/api/quotes', $this->quotePayload())
            ->assertStatus(403);
    }

    public function test_invoice_store_rejects_unrelated_platform_user_as_client(): void
    {
        [$contractor] = $this->makeContractorWithCompany();
        $stranger = $this->makeUser();

        $response = $this->actingAs($contractor)
            ->postJson('/portal/contractor/invoices', $this->invoicePayload(['client_id' => $stranger->id]));

        $response->assertStatus(422)->assertJsonValidationErrors('client_id');
        $response->assertJsonMissing(['email' => $stranger->email]);
        $this->assertSame(0, Invoice::count());
    }

    public function test_invoice_store_accepts_client_with_appointment_in_company(): void
    {
        [$contractor, $company] = $this->makeContractorWithCompany();
        $client = $this->makeUser();
        Appointment::create(['user_id' => $client->id, 'company_id' => $company->id, 'status' => 'completed']);

        $this->actingAs($contractor)
            ->postJson('/portal/contractor/invoices', $this->invoicePayload(['client_id' => $client->id]))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame($client->id, Invoice::firstOrFail()->user_id);
    }

    public function test_invoice_store_accepts_client_linked_via_company_customer(): void
    {
        [$contractor, $company] = $this->makeContractorWithCompany();
        $client = $this->makeUser();
        Customer::create([
            'company_id' => $company->id,
            'user_id' => $client->id,
            'first_name' => 'Linked',
            'lifecycle_stage' => 'customer',
        ]);

        $this->actingAs($contractor)
            ->postJson('/portal/contractor/invoices', $this->invoicePayload(['client_id' => $client->id]))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame($client->id, Invoice::firstOrFail()->user_id);
    }

    public function test_invoice_store_still_creates_new_client_by_email(): void
    {
        [$contractor] = $this->makeContractorWithCompany();

        $this->actingAs($contractor)
            ->postJson('/portal/contractor/invoices', $this->invoicePayload([
                'client_email' => 'brand.new@example.test',
                'client_first_name' => 'Brand',
            ]))
            ->assertOk()
            ->assertJson(['success' => true, 'client_created' => true]);

        $this->assertDatabaseHas('users', ['email' => 'brand.new@example.test']);
    }

    public function test_invoice_store_rejects_appointment_of_another_company(): void
    {
        [$contractor, $company] = $this->makeContractorWithCompany();
        $client = $this->makeUser();
        Appointment::create(['user_id' => $client->id, 'company_id' => $company->id, 'status' => 'completed']);
        $foreignAppointment = Appointment::create([
            'user_id' => $this->makeUser()->id,
            'company_id' => $this->otherCompany()->id,
            'status' => 'pending',
        ]);

        $this->actingAs($contractor)
            ->postJson('/portal/contractor/invoices', $this->invoicePayload([
                'client_id' => $client->id,
                'appointment_id' => $foreignAppointment->id,
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('appointment_id');

        $this->assertSame(0, Invoice::count());
    }

    public function test_invoice_store_accepts_own_appointment(): void
    {
        [$contractor, $company] = $this->makeContractorWithCompany();
        $client = $this->makeUser();
        $appointment = Appointment::create(['user_id' => $client->id, 'company_id' => $company->id, 'status' => 'completed']);

        $this->actingAs($contractor)
            ->postJson('/portal/contractor/invoices', $this->invoicePayload([
                'client_id' => $client->id,
                'appointment_id' => $appointment->id,
            ]))
            ->assertOk();

        $this->assertSame($appointment->id, Invoice::firstOrFail()->appointment_id);
    }

    /**
     * @param  array<string, bool|string>  $overrides
     */
    private function makeUser(array $overrides = []): User
    {
        $this->seq++;

        return User::create(array_merge([
            'first_name' => 'U',
            'last_name' => (string) $this->seq,
            'email' => 'u'.$this->seq.'@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ], $overrides));
    }

    /**
     * @return array{User, Company}
     */
    private function makeContractorWithCompany(): array
    {
        $contractor = $this->makeUser(['is_contractor' => true, 'active_profile' => 'contractor']);
        $company = Company::create(['owner_id' => $contractor->id, 'name' => 'Co '.$this->seq, 'is_active' => true]);

        return [$contractor, $company];
    }

    private function otherCompany(): Company
    {
        return Company::create(['owner_id' => $this->makeUser()->id, 'name' => 'Other '.$this->seq, 'is_active' => true]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{service_type: mixed, amount: mixed, ...<string, mixed>}
     */
    private function quotePayload(array $overrides = []): array
    {
        return array_merge([
            'service_type' => 'Plumbing',
            'amount' => 100,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{items: mixed, ...<string, mixed>}
     */
    private function invoicePayload(array $overrides = []): array
    {
        return array_merge([
            'items' => [['description' => 'Work', 'quantity' => 1, 'unit_price' => 50]],
        ], $overrides);
    }
}
