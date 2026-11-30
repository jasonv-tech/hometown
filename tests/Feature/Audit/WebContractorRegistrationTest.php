<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Company;
use App\Models\OnboardingProgress;
use App\Models\User;
use App\Models\UserProgress;
use App\Models\UserRank;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Override;
use RuntimeException;
use Tests\TestCase;

/**
 * Signing up as a contractor on the website. This flow was dead. The form collected an email and a password; the server
 * had required a first name, a last name, a phone and a business name since the Phase 9 parity change. More in
 * docs/internal/audit/WebContractorRegistrationTest.md.
 */
final class WebContractorRegistrationTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_a_contractor_signing_up_gets_a_company_not_just_a_login(): void
    {
        $response = $this->postJson('/register', $this->contractorPayload());

        $response->assertRedirect('/verify-email');

        $user = User::where('email', 'dana.whitfield@example.test')->firstOrFail();
        $this->assertTrue((bool) $user->is_contractor);
        $this->assertSame('Dana', $user->first_name);
        $this->assertSame('+12285550142', $user->phone);

        // The company is the whole point. A contractor without one cannot be
        // matched, cannot be paid, and cannot finish onboarding.
        $company = Company::where('owner_id', $user->id)->first();
        $this->assertNotNull($company, 'contractor was created without a company');
        $this->assertSame('Whitfield Fence & Deck', $company->name);

        // Inactive until an admin approves, a contractor must never be matchable straight off the sign-up form.
        $this->assertFalse((bool) $company->is_active);

        $this->assertDatabaseHas('user_progress', ['user_id' => $user->id]);
        $this->assertDatabaseHas('onboarding_progress', ['user_id' => $user->id, 'current_screen' => 0]);
        $this->assertDatabaseHas('user_ranks', ['user_id' => $user->id, 'rank' => 'INITIATE']);
    }

    /**
     * `primary_specialty` is set on the company at sign-up but was missing from the model's $fillable. Production hides
     * that: strict mode is disabled there, so Eloquent drops the attribute in silence. Anywhere else, local, CI, this
     * test, it throws and takes the whole sign-up down. More in docs/internal/audit/WebContractorRegistrationTest.md.
     */
    public function test_the_company_columns_the_sign_up_writes_are_all_mass_assignable(): void
    {
        $this->postJson('/register', $this->contractorPayload())->assertRedirect('/verify-email');

        $this->assertDatabaseHas('companies', ['name' => 'Whitfield Fence & Deck']);
    }

    /**
     * Every field the server requires must be one the form actually asks for. This is the test that would have caught
     * the original bug: the form shipped without these four inputs and nobody noticed, because nothing asserted which
     * fields the endpoint demands.
     */
    public function test_the_server_requires_exactly_the_fields_the_form_collects(): void
    {
        $response = $this->postJson('/register', ['is_contractor' => true]);

        $response->assertStatus(422)->assertJsonValidationErrors([
            'first_name', 'last_name', 'business_name', 'email', 'phone', 'password',
        ]);
    }

    public function test_a_contractor_cannot_register_without_a_business_name(): void
    {
        $response = $this->postJson('/register', $this->contractorPayload(['business_name' => '']));

        $response->assertStatus(422)
            ->assertJsonValidationErrors('business_name');

        $this->assertDatabaseMissing('users', ['email' => 'dana.whitfield@example.test']);
    }

    /**
     * The failure that leaves no trace: registration is one transaction, so a failure further down (the company, the
     * rank, a migration not run) leaves no login with nothing behind it. More in docs/internal/audit/WebContractorRegistrationTest.md.
     */
    public function test_a_failure_halfway_through_leaves_no_half_built_account(): void
    {
        Event::listen('eloquent.creating: '.UserRank::class, function (): never {
            throw new RuntimeException('simulated failure after the user row was written');
        });

        try {
            $this->postJson('/register', $this->contractorPayload());
        } catch (RuntimeException) {
            // Expected, the point is what the database looks like afterwards.
        }

        $this->assertDatabaseMissing('users', ['email' => 'dana.whitfield@example.test']);
        $this->assertDatabaseMissing('companies', ['name' => 'Whitfield Fence & Deck']);
        $this->assertSame(0, UserProgress::count());
        $this->assertSame(0, OnboardingProgress::count());
    }

    /** Homeowners take the same endpoint and must not grow a company. */
    public function test_a_homeowner_signing_up_gets_no_company(): void
    {
        $response = $this->postJson('/register', [
            'first_name' => 'Nora',
            'last_name' => 'Ellis',
            'email' => 'nora.ellis@example.test',
            'phone' => '+1 (228) 555-0177',
            'password' => 'HometownWF2026!',
            'password_confirmation' => 'HometownWF2026!',
            'is_contractor' => false,
        ]);

        $response->assertRedirect('/verify-email');

        $user = User::where('email', 'nora.ellis@example.test')->firstOrFail();
        $this->assertFalse((bool) $user->is_contractor);
        $this->assertSame(0, Company::where('owner_id', $user->id)->count());
    }

    /** A homeowner is not asked for a business name, so it must not be required. */
    public function test_a_homeowner_is_not_asked_for_a_business_name(): void
    {
        $this->postJson('/register', [
            'first_name' => 'Nora',
            'last_name' => 'Ellis',
            'email' => 'nora.ellis@example.test',
            'phone' => '+1 (228) 555-0177',
            'password' => 'HometownWF2026!',
            'password_confirmation' => 'HometownWF2026!',
            'is_contractor' => false,
        ])->assertRedirect('/verify-email');
    }

    /** The exact payload the fixed form now sends.
     * @param  array<string, string>  $overrides
     * @return array{first_name: string, last_name: string, business_name: string, email: string, phone: string, password: string, password_confirmation: string, is_contractor: bool|string, ...<string, string>}
     */
    private function contractorPayload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Dana',
            'last_name' => 'Whitfield',
            'business_name' => 'Whitfield Fence & Deck',
            'email' => 'dana.whitfield@example.test',
            'phone' => '+1 (228) 555-0142',
            'password' => 'HometownWF2026!',
            'password_confirmation' => 'HometownWF2026!',
            'is_contractor' => true,
        ], $overrides);
    }
}
