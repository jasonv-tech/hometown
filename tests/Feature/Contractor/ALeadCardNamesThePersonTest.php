<?php

declare(strict_types=1);

namespace Tests\Feature\Contractor;

use App\Models\Company;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every card on the pro's Leads board showed only the service: the page was
 * given the raw rows, and the name it prints, full_name, is not a column. It
 * reads the leads as the API gives them.
 */
final class ALeadCardNamesThePersonTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_lead_on_the_board_has_its_name(): void
    {
        $pro = User::factory()->create([
            'is_contractor' => true, 'active_profile' => 'contractor',
            'contractor_status' => User::CONTRACTOR_STATUS_APPROVED,
            'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED,
        ]);
        $pro->onboardingProgress()->forceCreate(['user_id' => $pro->id, 'profile_type' => 'contractor', 'is_completed' => true]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        Lead::create(['company_id' => $company->id, 'first_name' => 'Amanda', 'last_name' => 'Ramirez', 'service_type' => 'Carpentry', 'status' => 'new']);

        $leads = $this->actingAs($pro)->get('/portal/contractor/leads')->assertOk()->viewData('leads');
        $this->assertSame(['Amanda Ramirez', 'Carpentry'], [data_get($leads, 'new.0.full_name'), data_get($leads, 'new.0.service_type')]);

        $json = $this->actingAs($pro)->getJson('/portal/contractor/leads')->assertOk();
        $this->assertSame('Amanda Ramirez', $json->json('leads.new.0.full_name'));
    }
}
