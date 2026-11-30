<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use App\Models\UsLocation;
use App\Services\App\MapsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\Support\Expect;
use Tests\TestCase;

/**
 * Contractor prospecting. Google Maps Platform terms §3.2.3 allow keeping the place id and nothing else, so a saved
 * prospect stores only that plus its own status and notes, and the name and phone are read live every time.
 */
final class ProspectSearchTest extends TestCase
{
    use RefreshDatabase;

    private const array PLACE = [
        'place_id' => 'ChIJgulfport1',
        'name' => 'Coastal Roofing LLC',
        'address' => '123 Beach Blvd, Gulfport, MS',
        'phone' => '(228) 555-0142',
        'website' => 'https://coastalroofing.example',
        'rating' => 4.6,
        'review_count' => 88,
        'category' => 'Roofing contractor',
        'lat' => 30.3674,
        'lng' => -89.0928,
    ];

    public function test_a_zip_code_resolves_without_a_geocoding_call(): void
    {
        $this->actingContractor();
        $this->gulfport();
        $this->mockMaps();

        $res = $this->getJson('/api/app/prospects/search?trade=roofer&location=39501');

        $res->assertOk()
            ->assertJsonPath('meta.location', 'Gulfport, MS')
            ->assertJsonPath('data.0.name', 'Coastal Roofing LLC')
            ->assertJsonPath('data.0.already_saved', false);
    }

    public function test_a_city_and_state_also_resolve(): void
    {
        $this->actingContractor();
        $this->gulfport();
        $this->mockMaps();

        $this->getJson('/api/app/prospects/search?trade=plumber&location=Gulfport,+MS')
            ->assertOk()
            ->assertJsonPath('meta.location', 'Gulfport, MS');
    }

    public function test_an_unknown_place_is_a_clear_422_not_an_empty_list(): void
    {
        $this->actingContractor();
        $this->mockMaps();

        $this->getJson('/api/app/prospects/search?trade=roofer&location=99999')
            ->assertStatus(422)
            ->assertJsonValidationErrors('location');
    }

    public function test_saving_stores_the_place_id_and_nothing_else(): void
    {
        $this->actingContractor();
        $this->mockMaps();

        $this->postJson('/api/app/prospects', [
            'place_id' => self::PLACE['place_id'],
            'trade' => 'roofer',
        ])->assertCreated()->assertJsonPath('data.name', 'Coastal Roofing LLC');

        $lead = Lead::first();
        // The whole point: Google's content is not persisted.
        $this->assertSame(['google_place_id' => self::PLACE['place_id']], $lead?->snapshot);
        $this->assertNull($lead->first_name);
        $this->assertNull($lead->phone_e164);
        $this->assertSame('google_places', $lead->source);
    }

    public function test_saving_the_same_business_twice_does_not_duplicate_it(): void
    {
        $this->actingContractor();
        $this->mockMaps();

        $this->postJson('/api/app/prospects', ['place_id' => self::PLACE['place_id']])->assertCreated();
        $this->postJson('/api/app/prospects', ['place_id' => self::PLACE['place_id']])->assertOk();

        $this->assertSame(1, Lead::count());
    }

    public function test_a_search_flags_the_ones_already_on_the_list(): void
    {
        $this->actingContractor();
        $this->gulfport();
        $this->mockMaps();

        $this->postJson('/api/app/prospects', ['place_id' => self::PLACE['place_id']])->assertCreated();

        $this->getJson('/api/app/prospects/search?trade=roofer&location=39501')
            ->assertOk()
            ->assertJsonPath('data.0.already_saved', true);
    }

    public function test_the_list_merges_live_places_data_back_in(): void
    {
        $this->actingContractor();
        $this->mockMaps();
        $this->postJson('/api/app/prospects', ['place_id' => self::PLACE['place_id']])->assertCreated();

        $this->getJson('/api/app/prospects')
            ->assertOk()
            ->assertJsonPath('data.0.phone', '(228) 555-0142')
            ->assertJsonPath('data.0.rating', 4.6)
            ->assertJsonPath('data.0.status', 'new');
    }

    public function test_a_rep_can_move_a_prospect_and_change_their_mind(): void
    {
        $this->actingContractor();
        $this->mockMaps();
        $this->postJson('/api/app/prospects', ['place_id' => self::PLACE['place_id']])->assertCreated();
        $id = Lead::first()?->id;

        $this->patchJson("/api/app/prospects/{$id}", ['status' => 'qualifying'])->assertOk();
        $this->assertNotNull(Lead::findOrFail($id)->first_response_at);

        $this->patchJson("/api/app/prospects/{$id}", ['status' => 'lost'])->assertOk();
        // Lost is terminal in the CRM state machine, but a mis-tap has to be fixable, a rep would otherwise be stuck
        // with a wrong answer forever.
        $this->patchJson("/api/app/prospects/{$id}", ['status' => 'qualified'])->assertOk();
        $this->assertSame('qualified', Lead::findOrFail($id)->status->value);
    }

    public function test_notes_are_dated_and_kept_newest_first(): void
    {
        $this->actingContractor();
        $this->mockMaps();
        $this->postJson('/api/app/prospects', ['place_id' => self::PLACE['place_id']])->assertCreated();
        $id = Lead::first()?->id;

        $this->postJson("/api/app/prospects/{$id}/notes", ['body' => 'Left a voicemail'])->assertCreated();
        $this->postJson("/api/app/prospects/{$id}/notes", ['body' => 'Call back Tuesday'])->assertCreated();

        $this->getJson('/api/app/prospects')
            ->assertOk()
            ->assertJsonPath('data.0.notes.0.body', 'Call back Tuesday')
            ->assertJsonPath('data.0.notes.1.body', 'Left a voicemail');
    }

    public function test_another_companys_prospect_is_not_reachable(): void
    {
        $this->actingContractor();
        $this->mockMaps();
        $this->postJson('/api/app/prospects', ['place_id' => self::PLACE['place_id']])->assertCreated();
        $id = Lead::first()?->id;

        // a different contractor
        $this->actingContractor();
        $this->patchJson("/api/app/prospects/{$id}", ['status' => 'lost'])->assertNotFound();
        $this->deleteJson("/api/app/prospects/{$id}")->assertNotFound();
    }

    public function test_a_business_that_is_already_your_customer_says_so(): void
    {
        $user = $this->actingContractor();
        $this->gulfport();
        $this->mockMaps();
        Customer::create(['company_id' => $user->company?->id, 'first_name' => 'Coastal', 'phone_e164' => '+12285550142']);

        $this->getJson('/api/app/prospects/search?trade=roofer&location=39501')
            ->assertOk()
            ->assertJsonPath('data.0.already_a_customer', true);
    }

    public function test_another_pros_customer_is_not_yours(): void
    {
        $this->actingContractor();
        $this->gulfport();
        $this->mockMaps();
        $other = User::factory()->create();
        $otherCompany = Company::create(['owner_id' => $other->id, 'name' => 'Other Co '.$other->id]);
        Customer::create(['company_id' => $otherCompany->id, 'first_name' => 'Coastal', 'phone_e164' => '+12285550142']);

        $this->getJson('/api/app/prospects/search?trade=roofer&location=39501')
            ->assertOk()
            ->assertJsonPath('data.0.already_a_customer', false);
    }

    private function actingContractor(): User
    {
        // A subscriber: search is Tier 1, and the giveaway ends on December 1.
        $user = User::factory()->create(['app_tier1_active' => true]);
        $company = Company::create(['owner_id' => $user->id, 'name' => 'Test Co '.$user->id]);
        $user->setRelation('company', $company);
        $this->actingAs($user, 'sanctum');

        return $user;
    }

    private function gulfport(): void
    {
        UsLocation::create([
            'city' => 'Gulfport', 'state_name' => 'Mississippi', 'state_abbr' => 'MS',
            'zipcode' => '39501', 'latitude' => 30.3674, 'longitude' => -89.0928,
            'population' => 72000, 'city_slug' => 'gulfport',
        ]);
    }

    private function mockMaps(): void
    {
        $maps = Mockery::mock(MapsService::class);
        Expect::on($maps, 'searchBusinesses')->andReturn([self::PLACE]);
        Expect::on($maps, 'businessDetails')->andReturn(self::PLACE);
        Expect::on($maps, 'businessesByIds')->andReturn([self::PLACE['place_id'] => self::PLACE]);
        $this->app->instance(MapsService::class, $maps);
    }
}
