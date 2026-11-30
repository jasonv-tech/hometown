<?php

declare(strict_types=1);

namespace Tests\Feature\Webhooks;

use App\Models\Company;
use App\Models\Customer;
use App\Models\EmailMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Resend's webhook marks an email bounced or complained, and a complaint unsubscribes the customer. Nothing checked who
 * sent it, so anyone could post a complaint and silence a customer. It now verifies the Svix signature Resend sends,
 * and refuses everything until the secret is set.
 */
final class ResendSignatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_signed_complaint_unsubscribes_the_customer(): void
    {
        config(['services.resend.webhook_secret' => $this->secret()]);
        $customer = $this->customerWithEmail();

        $this->deliver($this->complaint())->assertOk();

        $this->assertFalse($customer->refresh()->email_opt_in);
    }

    public function test_a_complaint_signed_with_another_secret_is_refused(): void
    {
        config(['services.resend.webhook_secret' => $this->secret()]);
        $customer = $this->customerWithEmail();

        $this->deliver($this->complaint(), 'whsec_'.base64_encode('someone else'))->assertUnauthorized();

        $this->assertTrue($customer->refresh()->email_opt_in);
    }

    public function test_an_old_signed_delivery_is_refused(): void
    {
        config(['services.resend.webhook_secret' => $this->secret()]);
        $this->customerWithEmail();

        $this->deliver($this->complaint(), timestamp: time() - 600)->assertUnauthorized();
    }

    public function test_without_a_secret_nothing_is_accepted(): void
    {
        config(['services.resend.webhook_secret' => null]);
        $customer = $this->customerWithEmail();

        $this->deliver($this->complaint())->assertStatus(503);

        $this->assertTrue($customer->refresh()->email_opt_in);
    }

    /** The shape Resend gives: whsec_ and the key in base64. Built here so no key-like literal sits in the repo. */
    private function secret(): string
    {
        return 'whsec_'.base64_encode('a signing key for tests only');
    }

    private function customerWithEmail(): Customer
    {
        $owner = User::create([
            'first_name' => 'Pro', 'last_name' => 'Owner', 'email' => 'owner@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);
        $company = Company::create(['owner_id' => $owner->id, 'name' => 'Co', 'is_active' => true]);
        $customer = Customer::create(['company_id' => $company->id, 'first_name' => 'Maria', 'email' => 'maria@example.test', 'email_opt_in' => true]);
        EmailMessage::create([
            'company_id' => $company->id, 'to' => 'maria@example.test', 'from' => 'noreply@wfskills.com',
            'provider_message_id' => 'em_123', 'status' => 'sent', 'direction' => 'outbound',
            'subject_line' => 'Spring deals', 'body' => '<p>Hi</p>',
        ]);

        return $customer;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return TestResponse<Response>
     */
    private function deliver(array $payload, ?string $secret = null, ?int $timestamp = null): TestResponse
    {
        $secret ??= $this->secret();
        $body = (string) json_encode($payload);
        $id = 'msg_2KWPBgLlAfxdpx2AI54pPJ85f4W';
        $timestamp ??= time();
        $key = base64_decode(substr($secret, 6), true);
        $signature = base64_encode(hash_hmac('sha256', "{$id}.{$timestamp}.{$body}", (string) $key, true));

        return $this->call('POST', '/api/webhooks/email/webhook', [], [], [], [
            'HTTP_SVIX_ID' => $id,
            'HTTP_SVIX_TIMESTAMP' => (string) $timestamp,
            'HTTP_SVIX_SIGNATURE' => "v1,{$signature}",
            'CONTENT_TYPE' => 'application/json',
        ], $body);
    }

    /**
     * @return array{type: string, data: array{email_id: string}} array<string,
     */
    private function complaint(): array
    {
        return ['type' => 'email.complained', 'data' => ['email_id' => 'em_123']];
    }
}
