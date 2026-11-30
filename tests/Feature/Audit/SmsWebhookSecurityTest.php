<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Company;
use App\Models\Customer;
use App\Models\SmsMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SmsWebhookSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_twilio_inbound_route_is_gone(): void
    {
        $this->post('/api/webhooks/twilio/inbound', [
            'From' => '+15551234567',
            'Body' => 'STOP',
        ])->assertNotFound();
    }

    public function test_twilio_status_route_is_gone(): void
    {
        $this->post('/api/webhooks/twilio/status', [
            'MessageSid' => 'SMfake',
            'MessageStatus' => 'delivered',
        ])->assertNotFound();
    }

    public function test_forged_stop_cannot_opt_out_customer_or_inject_messages(): void
    {
        $customer = $this->makeCustomer('+15551234567');

        $this->post('/api/webhooks/twilio/inbound', [
            'From' => '+15551234567',
            'To' => '+15559990000',
            'Body' => 'STOP',
        ])->assertNotFound();

        $this->assertTrue($customer->refresh()->sms_opt_in);
        $this->assertSame(0, SmsMessage::where('from', '+15551234567')->where('direction', 'inbound')->count());
    }

    public function test_telnyx_webhook_rejects_unsigned_request_when_key_configured(): void
    {
        config(['services.telnyx.public_key' => base64_encode(str_repeat('k', 32))]);

        $this->postJson('/api/webhooks/telnyx', [
            'data' => [
                'event_type' => 'message.received',
                'payload' => ['from' => ['phone_number' => '+15551234567'], 'text' => 'STOP'],
            ],
        ])->assertStatus(401);
    }

    private function makeCustomer(string $phone): Customer
    {
        $owner = User::create([
            'first_name' => 'Owner',
            'last_name' => 'Sms',
            'email' => 'owner.sms@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $company = Company::create(['owner_id' => $owner->id, 'name' => 'Co', 'is_active' => true]);

        return Customer::create([
            'company_id' => $company->id,
            'first_name' => 'Optin',
            'lifecycle_stage' => 'lead',
            'phone_e164' => $phone,
            'sms_opt_in' => true,
        ]);
    }
}
