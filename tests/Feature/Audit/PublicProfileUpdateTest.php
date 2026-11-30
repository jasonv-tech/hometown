<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Mail\ContractorProfileChangeRequestedMail;
use App\Models\Company;
use App\Models\ContractorProfileChangeRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

final class PublicProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
    }

    public function test_update_round_trips_through_edit(): void
    {
        [$contractor, $company] = $this->makeContractorWithCompany();

        $this->actingAs($contractor)
            ->postJson('/portal/contractor/api/public-profile', $this->payload($company, [
                'slug' => 'round-trip-co',
                'bio' => 'We fix everything.',
                'email' => 'public@example.test',
                'phone' => '555-0100',
                'services' => ['Plumbing', 'Drywall'],
            ]))
            ->assertOk()
            ->assertJson(['saved' => true, 'name_queued' => false]);

        $this->assertDatabaseHas('companies', ['id' => $company->id, 'public_slug' => 'round-trip-co']);

        $this->actingAs($contractor)
            ->get('/portal/contractor/public-profile')
            ->assertOk()
            ->assertViewHas('companyProfile', fn (array $profile): bool => ($profile['slug'] ?? null) === 'round-trip-co'
                && ($profile['bio'] ?? null) === 'We fix everything.'
                && ($profile['email'] ?? null) === 'public@example.test'
                && ($profile['phone'] ?? null) === '555-0100'
                && ($profile['services'] ?? null) === ['Plumbing', 'Drywall']);
    }

    public function test_slug_of_another_company_is_rejected(): void
    {
        [$contractor, $company] = $this->makeContractorWithCompany();
        $other = Company::create(['owner_id' => $this->makeUser()->id, 'name' => 'Other', 'is_active' => true]);
        $other->public_slug = 'taken-slug';
        $other->save();

        $this->actingAs($contractor)
            ->postJson('/portal/contractor/api/public-profile', $this->payload($company, ['slug' => 'taken-slug']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('slug');

        $this->assertNull($company->refresh()->public_slug);
    }

    public function test_own_current_slug_is_accepted(): void
    {
        [$contractor, $company] = $this->makeContractorWithCompany();
        $company->public_slug = 'my-own-slug';
        $company->save();

        $this->actingAs($contractor)
            ->postJson('/portal/contractor/api/public-profile', $this->payload($company, ['slug' => 'my-own-slug']))
            ->assertOk()
            ->assertJson(['saved' => true]);

        $this->assertSame('my-own-slug', $company->refresh()->public_slug);
    }

    public function test_invalid_slug_formats_are_rejected(): void
    {
        [$contractor, $company] = $this->makeContractorWithCompany();

        foreach (['Has Space', 'UPPER-CASE', '-leading', 'trailing-', 'under_score', 'ab'] as $bad) {
            $this->actingAs($contractor)
                ->postJson('/portal/contractor/api/public-profile', $this->payload($company, ['slug' => $bad]))
                ->assertStatus(422)
                ->assertJsonValidationErrors('slug');
        }

        $this->assertNull($company->refresh()->public_slug);
    }

    public function test_verified_contractor_name_change_is_queued_not_applied(): void
    {
        [$contractor, $company] = $this->makeContractorWithCompany([
            'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED,
        ]);
        $originalName = $company->name;

        $this->actingAs($contractor)
            ->postJson('/portal/contractor/api/public-profile', $this->payload($company, ['name' => 'Rebranded LLC']))
            ->assertOk()
            ->assertJson(['saved' => true, 'name_queued' => true]);

        $this->assertSame($originalName, $company->refresh()->name);

        $request = ContractorProfileChangeRequest::sole();
        $this->assertSame($contractor->id, $request->user_id);
        $this->assertSame('companies', $request->target_table);
        $this->assertSame($company->id, $request->target_id);
        $this->assertSame(ContractorProfileChangeRequest::STATUS_PENDING, $request->status);
        $this->assertSame('Rebranded LLC', data_get($request->field_diffs, 'name.to'));
    }

    /** A change to review reaches the team's inbox, not a developer's address or a mailbox that was never created. */
    public function test_the_team_hears_about_a_change_to_review(): void
    {
        config(['mail.admin_recipients' => ['team@example.test', 'owner@example.test']]);
        [$contractor, $company] = $this->makeContractorWithCompany([
            'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED,
        ]);

        $this->actingAs($contractor)
            ->postJson('/portal/contractor/api/public-profile', $this->payload($company, ['name' => 'Rebranded LLC']))
            ->assertOk();

        $sentTo = $this->queuedMail(ContractorProfileChangeRequestedMail::class)
            ->flatMap(fn (ContractorProfileChangeRequestedMail $mail): array => array_column($mail->to, 'address'))->sort()->values()->all();
        $this->assertSame(['owner@example.test', 'team@example.test'], $sentTo);
    }

    public function test_unverified_contractor_name_change_applies_directly(): void
    {
        [$contractor, $company] = $this->makeContractorWithCompany();

        $this->actingAs($contractor)
            ->postJson('/portal/contractor/api/public-profile', $this->payload($company, ['name' => 'Fresh Name Co']))
            ->assertOk()
            ->assertJson(['saved' => true, 'name_queued' => false]);

        $this->assertSame('Fresh Name Co', $company->refresh()->name);
        $this->assertSame(0, ContractorProfileChangeRequest::count());
    }

    public function test_guest_cannot_update(): void
    {
        $this->postJson('/portal/contractor/api/public-profile', ['name' => 'X'])
            ->assertStatus(401);

        $this->post('/portal/contractor/api/public-profile', ['name' => 'X'])
            ->assertRedirect(route('web.login'));
    }

    public function test_non_contractor_is_redirected_away(): void
    {
        $client = $this->makeUser();

        $this->actingAs($client)
            ->post('/portal/contractor/api/public-profile', ['name' => 'X'])
            ->assertRedirect(route('portal.client'));

        $this->assertSame(0, ContractorProfileChangeRequest::count());
    }

    public function test_public_booking_page_reflects_saved_profile(): void
    {
        [$contractor, $company] = $this->makeContractorWithCompany([
            'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED,
        ]);

        $this->actingAs($contractor)
            ->postJson('/portal/contractor/api/public-profile', $this->payload($company, [
                'slug' => 'public-facing-co',
                'bio' => 'Award-winning drywall repair.',
                'phone' => '555-0142',
                'email' => 'bookings@example.test',
            ]))
            ->assertOk();

        $this->get('/b/public-facing-co')
            ->assertOk()
            ->assertSee('Award-winning drywall repair.')
            ->assertSee('555-0142')
            ->assertSee('bookings@example.test');
    }

    /** @param  array<string, mixed>  $overrides */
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
     * @param  array<string, string>  $userOverrides
     * @return array{User, Company}
     */
    private function makeContractorWithCompany(array $userOverrides = []): array
    {
        $contractor = $this->makeUser(array_merge([
            'is_contractor' => true,
            'active_profile' => 'contractor',
        ], $userOverrides));
        $company = Company::create(['owner_id' => $contractor->id, 'name' => 'Co '.$this->seq, 'is_active' => true]);

        return [$contractor, $company];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{name: mixed, ...}
     */
    private function payload(Company $company, array $overrides = []): array
    {
        return array_merge(['name' => $company->name], $overrides);
    }
}
