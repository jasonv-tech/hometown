<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Mail\ContractorApprovedMail;
use App\Mail\ContractorCompleteProfileMail;
use App\Mail\ContractorPendingReviewMail;
use App\Mail\ContractorRejectedMail;
use App\Models\Company;
use App\Models\ContractorVerificationDocument;
use App\Models\Specialty;
use App\Models\SpecialtySubtype;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

/**
 * Customers are told the pros they book are verified by the Hometown team, so the approval queue shows whether a pro
 * sent an ID, and approving does not mark whatever they uploaded as checked. More in
 * docs/internal/audit/ApprovingAProIsOneRuleTest.md.
 */
final class ApprovingAProIsOneRuleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->admin = User::factory()->create(['role' => 'super_admin']);
    }

    public function test_a_pro_with_no_id_is_not_approved_unless_the_team_says_so(): void
    {
        $pro = $this->pro();

        $this->actingAs($this->admin)->post("/dashboard/v2/pending-contractors/{$pro->id}/approve")
            ->assertSessionHas('error', 'Dana hasn’t sent an ID we can accept.');
        $this->assertSame(User::CONTRACTOR_STATUS_PENDING, $pro->refresh()->contractor_status);

        $this->actingAs($this->admin)->post("/dashboard/v2/pending-contractors/{$pro->id}/approve", ['without_id' => 1]);
        $this->assertSame(User::CONTRACTOR_STATUS_APPROVED, $pro->refresh()->contractor_status);
    }

    public function test_approving_a_pro_whose_id_is_in_approves_the_id_and_emails_them(): void
    {
        $pro = $this->pro();
        $id = $this->idFront($pro);

        $this->actingAs($this->admin)->post("/dashboard/v2/pending-contractors/{$pro->id}/approve")
            ->assertSessionHas('success', 'Dana is approved. Customers can book them now.');

        $this->assertSame('approved', $id->refresh()->status);
        Mail::assertQueued(ContractorApprovedMail::class, fn (ContractorApprovedMail $mail): bool => $mail->hasTo($pro->email)
            && $mail->stillNeeded === []
            && str_contains($mail->render(), 'Customers can now find and book you through Homie'));
    }

    public function test_approving_despite_the_profile_says_what_is_left_to_the_team_and_the_pro(): void
    {
        $pro = $this->pro(complete: false);
        $this->idFront($pro);

        $this->actingAs($this->admin)->post("/dashboard/v2/pending-contractors/{$pro->id}/approve", ['force' => 1])
            ->assertSessionHas('success', fn (?string $flash): bool => str_starts_with((string) $flash, 'Dana is approved. Customers can find them once they add their service area, ZIP code and trade.'));

        Mail::assertQueued(ContractorApprovedMail::class, function (ContractorApprovedMail $mail): bool {
            $html = $mail->render();

            return str_contains($html, 'Customers can find and book you through Homie once your profile has:')
                && str_contains($html, 'Your service area')
                && ! str_contains($html, 'Customers can now find and book you');
        });
    }

    public function test_the_verifications_queue_applies_the_same_rule_and_tells_the_pro(): void
    {
        $pro = $this->pro(complete: false);
        $this->idFront($pro);

        $this->actingAs($this->admin)->post("/dashboard/v2/verifications/{$pro->id}/approve")
            ->assertSessionHas('error', fn (?string $e): bool => str_contains((string) $e, 'Missing: service area'));
        Mail::assertNothingQueued();

        $this->actingAs($this->admin)->post("/dashboard/v2/verifications/{$pro->id}/reject", ['reason' => 'The ID photo is too blurry to read.']);
        Mail::assertQueued(ContractorRejectedMail::class, fn (ContractorRejectedMail $mail): bool => $mail->hasTo($pro->email));
        $this->assertFalse((bool) $pro->companies()->firstOrFail()->is_active);
    }

    /**
     * Approving waits for an ID, and nobody asked the pro for one: Remind listed
     * only the profile and told the team "You can approve them", and the welcome
     * email said the team was already checking.
     */
    public function test_the_pro_is_asked_for_their_id(): void
    {
        $pro = $this->pro();

        $this->actingAs($this->admin)->post("/dashboard/v2/pending-contractors/{$pro->id}/remind")
            ->assertSessionHas('success', 'Asked Dana for their ID.');
        Mail::assertQueued(ContractorCompleteProfileMail::class, function (ContractorCompleteProfileMail $mail): bool {
            $html = $mail->render();

            return $mail->envelope()->subject === 'Send your ID so customers can book you'
                && str_contains($html, 'We can approve your application once you send a photo of the front of your ID.')
                && ! str_contains($html, 'finish a few things') && str_contains($html, '/portal/contractor/verification');
        });
        $welcome = new ContractorPendingReviewMail($pro);
        $this->assertSame('Send your ID so we can verify your business', $welcome->envelope()->subject);
        $this->assertStringContainsString('Send us a photo of the front of your ID', $welcome->render());

        $this->idFront($pro);
        $this->actingAs($this->admin)->post("/dashboard/v2/pending-contractors/{$pro->id}/remind")
            ->assertSessionHas('info', 'Dana’s profile is complete and their ID is in. You can approve them.');
        $this->assertStringNotContainsString('Send us a photo', new ContractorPendingReviewMail($this->reloaded($pro))->render());
        $this->assertSame('We’re reviewing your business', new ContractorPendingReviewMail($this->reloaded($pro))->envelope()->subject);
    }

    /** The dashboard counted every pending pro, the queue only those with a real business: 13 against 0 + 6. */
    public function test_the_dashboard_counts_the_queue(): void
    {
        $this->pro();
        $this->idFront($this->pro());
        User::factory()->create(['is_contractor' => true, 'contractor_status' => User::CONTRACTOR_STATUS_PENDING]);

        $props = data_get($this->actingAs($this->admin)->get('/dashboard/v2/pending-contractors')->viewData('page'), 'props');
        $stats = data_get($this->actingAs($this->admin)->get('/dashboard/v2')->viewData('page'), 'props.stats');

        $this->assertSame(['ready' => 1, 'missing' => 1], data_get($props, 'counts'));
        $this->assertSame([2, 1], [data_get($stats, 'pending_contractors'), data_get($stats, 'pending_contractors_ready')]);
        // Each row says whether it is ready by the same rule: the page keeps no copy of it.
        $this->assertSame([false, true], collect($this->arr(data_get($props, 'contractors.data')))->sortBy('id')->pluck('ready')->values()->all());
    }

    private function pro(bool $complete = true): User
    {
        $pro = User::factory()->create([
            'first_name' => 'Dana', 'is_contractor' => true, 'contractor_status' => User::CONTRACTOR_STATUS_PENDING,
            'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_UNDER_REVIEW,
            'email_verified_at' => now(),
        ]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => false, 'is_admin' => false]);
        if ($complete) {
            $company->forceFill(['service_area' => 'Biloxi', 'latitude' => 30.39, 'longitude' => -88.88])->save();
            $company->specialtySubtypes()->attach(SpecialtySubtype::firstOrCreate(
                ['specialty_id' => Specialty::firstOrCreate(['slug' => 'fencing'], ['name' => 'Fencing'])->id, 'name' => 'Fence repair'],
                ['tags' => ['fence']],
            )->id);
        }

        return $pro;
    }

    private function idFront(User $pro, string $status = 'pending'): ContractorVerificationDocument
    {
        return ContractorVerificationDocument::create(['user_id' => $pro->id, 'type' => 'id_front', 'file_path' => 'verification/id.jpg', 'status' => $status, 'uploaded_at' => now()]);
    }
}
