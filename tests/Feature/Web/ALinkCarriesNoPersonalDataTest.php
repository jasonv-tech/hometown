<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "Quote", "Schedule" and "Message" on a customer's page put their name, email and phone in the link, and every server
 * log, browser history and Referer kept them. The links name the customer by id; each page finds the record itself, and
 * only in the pro's own book.
 */
final class ALinkCarriesNoPersonalDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_pages_start_from_the_customer_the_link_names_by_id(): void
    {
        $this->withoutVite();
        $pro = User::factory()->create(['is_contractor' => true, 'active_profile' => 'contractor']);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $jane = Customer::create(['company_id' => $company->id, 'first_name' => 'Jane', 'last_name' => 'Porter', 'email' => 'jane@example.test', 'phone_e164' => '+16015550147']);
        $theirs = Customer::create(['company_id' => Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Gulf Coast Fence', 'is_active' => true])->id, 'first_name' => 'Ana', 'email' => 'ana@example.test']);

        $this->actingAs($pro)->get("/portal/contractor/quick-schedule?customer_id={$jane->id}")->assertOk()
            ->assertViewHas('prefillCustomer', ['id' => $jane->id, 'name' => 'Jane Porter', 'email' => 'jane@example.test', 'phone' => '+16015550147']);
        $this->actingAs($pro)->get("/portal/contractor/quotes?new=1&customer_id={$jane->id}")->assertOk()
            ->assertViewHas('prefillCustomer', fn (mixed $prefill): bool => data_get($prefill, 'id') === $jane->id);
        $this->actingAs($pro)->get("/portal/contractor/messages?customer_id={$jane->id}")->assertOk()
            ->assertViewHas('wantedEmail', 'jane@example.test');
        // Another business's customer is nobody here.
        $this->actingAs($pro)->get("/portal/contractor/quick-schedule?customer_id={$theirs->id}")->assertOk()->assertViewHas('prefillCustomer', fn (mixed $prefill): bool => $prefill === null);

        $page = (string) file_get_contents(resource_path('js/web/pages/v2/ContractorCustomerDetail.tsx'));
        $this->assertDoesNotMatchRegularExpression('/customer_(name|email|phone)=/', $page);
    }
}
