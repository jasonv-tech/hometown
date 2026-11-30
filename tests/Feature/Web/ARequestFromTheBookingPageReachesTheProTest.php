<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Mail\BookingPageRequestMail;
use App\Models\Company;
use App\Models\Lead;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

/**
 * "Request a quote" on a pro's public page said "Quote request sent!" and
 * sent nothing: the visitor waited for a call that never came.
 */
final class ARequestFromTheBookingPageReachesTheProTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $pro = User::create([
            'first_name' => 'Dana', 'last_name' => 'Whitfield', 'email' => 'dana@whitfieldfence.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'email_verified_at' => now(),
            'is_contractor' => true, 'active_profile' => 'contractor',
            'contractor_status' => User::CONTRACTOR_STATUS_APPROVED,
            'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED,
        ]);
        $this->company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $this->company->forceFill(['public_slug' => 'whitfield-fence'])->save();
    }

    public function test_the_request_becomes_a_lead_and_an_email_the_pro_can_answer(): void
    {
        $this->postJson('/b/whitfield-fence/request', [
            'name' => 'Maria Lopez', 'phone' => '601-555-0143', 'service' => 'Gate repair',
            'description' => 'The gate drags on the ground and will not latch.',
        ])->assertCreated();

        $lead = Lead::sole();
        $this->assertSame($this->company->id, $lead->company_id);
        $this->assertSame('+16015550143', $lead->phone_e164);
        $this->assertSame('booking_page', $lead->source);
        Mail::assertQueued(BookingPageRequestMail::class, fn (BookingPageRequestMail $mail): bool => $mail->hasTo('dana@whitfieldfence.test')
            && str_contains(Typed::string($mail->render()), '(601) 555-0143'));
    }

    public function test_a_way_to_reach_them_is_required(): void
    {
        $this->postJson('/b/whitfield-fence/request', ['name' => 'Maria', 'description' => 'Gate repair'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'phone']);

        $this->assertSame(0, Lead::count());
    }

    public function test_a_bot_filling_the_hidden_field_is_thanked_and_ignored(): void
    {
        $this->postJson('/b/whitfield-fence/request', [
            'name' => 'Bot', 'email' => 'bot@example.test', 'description' => 'Buy links', 'website' => 'https://spam.example',
        ])->assertCreated();

        $this->assertSame(0, Lead::count());
        Mail::assertNothingQueued();
    }

    public function test_a_business_that_is_not_public_takes_no_requests(): void
    {
        $this->company->forceFill(['is_active' => false])->save();

        $this->postJson('/b/whitfield-fence/request', ['name' => 'Maria', 'email' => 'maria@example.test', 'description' => 'Gate'])->assertNotFound();
    }
}
