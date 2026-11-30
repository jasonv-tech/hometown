<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Override;
use Tests\TestCase;

/**
 * The customers page showed 25 of "102 total" with no way past them, searched
 * those 25 by name only and summed its cards from them.
 */
final class EveryCustomerIsWithinReachTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->pro = User::create([
            'first_name' => 'Dana', 'last_name' => 'Whitfield', 'email' => 'dana@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
            'is_contractor' => true, 'active_profile' => 'contractor',
        ]);
        $company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        foreach (range(1, 30) as $n) {
            Customer::create(['company_id' => $company->id, 'first_name' => "Customer {$n}", 'lifecycle_stage' => $n <= 10 ? 'active' : 'lead']);
        }

        // Someone who only texted: no name, just the number.
        Customer::create(['company_id' => $company->id, 'first_name' => '', 'phone_e164' => '+12285550147', 'lifecycle_stage' => 'lead']);
    }

    public function test_the_cards_count_every_customer_and_the_rest_are_a_page_away(): void
    {
        $response = $this->actingAs($this->pro)->get('/portal/contractor/customers')->assertOk();

        $this->assertSame(31, data_get($response->viewData('stats'), 'total'));
        $this->assertSame(10, data_get($response->viewData('stats'), 'booked'));
        $customers = $response->viewData('customers');
        $this->assertInstanceOf(LengthAwarePaginator::class, $customers);
        $this->assertSame(2, $customers->lastPage());
        $this->assertCount(6, $this->arr($this->viewed($this->actingAs($this->pro)->get('/portal/contractor/customers?page=2'), 'customers')));
    }

    public function test_a_customer_who_left_only_a_phone_is_found_by_it(): void
    {
        $found = $this->viewed($this->actingAs($this->pro)->get('/portal/contractor/customers?search=(228) 555-0147'), 'customers');

        $this->assertSame(['+12285550147'], $found->pluck('phone_e164')->all());
    }
}
