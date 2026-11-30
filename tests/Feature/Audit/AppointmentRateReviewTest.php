<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class AppointmentRateReviewTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    public function test_rating_creates_a_company_review_row(): void
    {
        $client = $this->client();
        $appointment = $this->completedAppointment($client);
        Sanctum::actingAs($client);

        $this->postJson("/api/appointments/{$appointment->id}/rate", [
            'rating' => 5,
            'review' => 'Great work',
        ])->assertOk();

        $this->assertSame(5, (int) $appointment->refresh()->rating);
        $this->assertDatabaseHas('reviews', [
            'reviewable_type' => (new Company)->getMorphClass(),
            'reviewable_id' => $appointment->company_id,
            'user_id' => $client->id,
            'stars' => 5,
            'comment' => 'Great work',
        ]);
    }

    public function test_double_rating_is_rejected(): void
    {
        $client = $this->client();
        $appointment = $this->completedAppointment($client);
        Sanctum::actingAs($client);

        $this->postJson("/api/appointments/{$appointment->id}/rate", ['rating' => 4])->assertOk();
        $this->postJson("/api/appointments/{$appointment->id}/rate", ['rating' => 1])->assertStatus(422);

        $this->assertSame(1, Review::count());
    }

    public function test_incomplete_appointment_cannot_be_rated(): void
    {
        $client = $this->client();
        $appointment = $this->completedAppointment($client);
        $appointment->update(['status' => 'scheduled']);
        Sanctum::actingAs($client);

        $this->postJson("/api/appointments/{$appointment->id}/rate", ['rating' => 5])->assertStatus(422);

        $this->assertDatabaseCount('reviews', 0);
    }

    private function client(): User
    {
        $this->seq++;

        return User::create([
            'first_name' => 'Cli',
            'last_name' => (string) $this->seq,
            'email' => 'cli'.$this->seq.'@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
    }

    private function completedAppointment(User $client): Appointment
    {
        $ownerUser = $this->client();
        $company = Company::create(['owner_id' => $ownerUser->id, 'name' => 'Acme', 'is_active' => true]);

        return Appointment::create([
            'user_id' => $client->id,
            'company_id' => $company->id,
            'status' => 'completed',
        ]);
    }
}
