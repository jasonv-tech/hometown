<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProfileQuickUpdateAddressTest extends TestCase
{
    use RefreshDatabase;

    private const string URL = '/portal/api/profile-completeness/update';

    public function test_zipcode_quick_update_creates_an_address_the_relation_can_find(): void
    {
        $user = $this->user();

        $this->actingAs($user)
            ->postJson(self::URL, ['key' => 'zipcode', 'value' => '78701'])
            ->assertOk();

        // The morph relation must see it, a row keyed by a bare user_id would be invisible here (the orphan bug).
        $this->assertSame(1, $user->addresses()->count());
        $this->assertSame('78701', $user->defaultAddress()->first()?->zipcode);
    }

    public function test_second_update_reuses_the_address_instead_of_orphaning_a_new_one(): void
    {
        $user = $this->user();

        $this->actingAs($user)->postJson(self::URL, ['key' => 'zipcode', 'value' => '78701'])->assertOk();
        $this->actingAs($user)->postJson(self::URL, ['key' => 'zipcode', 'value' => '90210'])->assertOk();

        $this->assertSame(1, $user->addresses()->count());
        $this->assertSame('90210', $user->defaultAddress()->first()?->zipcode);
    }

    public function test_service_address_quick_update_creates_a_linked_address(): void
    {
        $user = $this->user();

        $this->actingAs($user)
            ->postJson(self::URL, [
                'key' => 'service_address',
                'line1' => '123 Main St',
                'city' => 'Austin',
                'state' => 'TX',
                'zipcode' => '78701',
            ])
            ->assertOk();

        $address = $user->addresses()->first();
        $this->assertInstanceOf(Address::class, $address);
        $this->assertSame('123 Main St', $address->line1);
        $this->assertTrue((bool) $address->is_default);
    }

    private function user(): User
    {
        return User::factory()->create([
            'is_contractor' => true,
            'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED,
        ]);
    }
}
