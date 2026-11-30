<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** A pro opens "Add a customer profile" and turns it on; the page carries only what the shell shows. */
final class AProCanAddACustomerProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_pro_opens_the_page_and_turns_the_customer_profile_on(): void
    {
        $pro = User::factory()->create();
        $pro->forceFill(['first_name' => 'Dana', 'last_name' => 'Whitfield', 'is_contractor' => true, 'active_profile' => 'contractor', 'phone' => '+12285550142'])->save();

        $this->actingAs($pro)->get('/portal/become-client')
            ->assertOk()
            ->assertSeeHtml('data-page="become-client"')
            ->assertSee('Whitfield')
            ->assertDontSee('2285550142')
            ->assertDontSee((string) $pro->password);

        $this->actingAs($pro)->postJson('/portal/become-client/start')
            ->assertOk()
            ->assertJsonPath('redirect', route('portal.client'));

        $pro->refresh();
        $this->assertTrue((bool) $pro->is_dual_profile);
        $this->assertSame('client', $pro->active_profile);
    }
}
