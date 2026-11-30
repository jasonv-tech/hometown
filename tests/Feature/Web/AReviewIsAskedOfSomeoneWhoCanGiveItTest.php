<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * "Request a review" offered jobs whose customer was the pro (a job booked by text is filed under the pro's account) or
 * a placeholder with a.local address. The request went to the pro, or to nobody, and the pro was told "Dana Whitfield
 * was asked to rate the job".
 */
final class AReviewIsAskedOfSomeoneWhoCanGiveItTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_customers_an_email_reaches_are_offered(): void
    {
        Mail::fake();
        $pro = User::factory()->create(['is_contractor' => true, 'active_profile' => 'contractor']);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $job = fn (User $customer): Appointment => Appointment::create([
            'company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'completed',
            'service_title' => 'Gate repair', 'scheduled_at' => now()->subDay(),
        ]);
        $real = $job(User::factory()->create(['first_name' => 'Maria', 'email' => 'maria@example.com']));
        $byText = $job($pro);
        $placeholder = $job(User::factory()->create(['email' => 'offplatform+company1@hometown.local']));

        $offered = collect($this->arr($this->actingAs($pro)->getJson('/portal/contractor/api/reviews/requestable')->assertOk()->json('jobs')))->pluck('id')->all();

        $this->assertSame([$real->id], $offered);
        $this->actingAs($pro)->postJson('/portal/contractor/api/reviews/request', ['appointment_id' => $byText->id])->assertStatus(422);
        $this->actingAs($pro)->postJson('/portal/contractor/api/reviews/request', ['appointment_id' => $placeholder->id])->assertStatus(422);
        $this->actingAs($pro)->postJson('/portal/contractor/api/reviews/request', ['appointment_id' => $real->id])->assertOk();
    }
}
