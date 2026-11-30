<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class AuthorizationHardeningTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    public function test_appointment_show_forbidden_for_outsider(): void
    {
        $owner = $this->makeUser();
        $outsider = $this->makeUser();
        $company = Company::create(['owner_id' => $this->makeUser()->id, 'name' => 'Co', 'is_active' => true]);
        $appt = Appointment::create(['user_id' => $owner->id, 'company_id' => $company->id, 'status' => 'pending']);

        Sanctum::actingAs($outsider);
        $this->getJson("/api/appointments/{$appt->id}")->assertForbidden();
    }

    public function test_appointment_show_allowed_for_owner(): void
    {
        $owner = $this->makeUser();
        $company = Company::create(['owner_id' => $this->makeUser()->id, 'name' => 'Co', 'is_active' => true]);
        $appt = Appointment::create(['user_id' => $owner->id, 'company_id' => $company->id, 'status' => 'pending']);

        Sanctum::actingAs($owner);
        $this->getJson("/api/appointments/{$appt->id}")->assertOk();
    }

    public function test_login_returns_401_credentials_for_missing_and_wrong_password(): void
    {
        $user = $this->makeUser();

        $this->postJson('/api/login', ['email' => 'nobody@example.test', 'password' => 'x'])
            ->assertStatus(401)
            ->assertJson(['error' => 'Invalid credentials']);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertStatus(401)
            ->assertJson(['error' => 'Invalid credentials']);
    }

    private function makeUser(): User
    {
        $this->seq++;

        return User::create([
            'first_name' => 'U',
            'last_name' => (string) $this->seq,
            'email' => 'u'.$this->seq.'@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
    }
}
