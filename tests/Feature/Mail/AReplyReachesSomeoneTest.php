<?php

declare(strict_types=1);

namespace Tests\Feature\Mail;

use App\Mail\BookingPageRequestMail;
use App\Mail\ContractorCompleteProfileMail;
use App\Mail\ContractorRejectedMail;
use App\Mail\InvoiceIssuedMail;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Emails that say "reply to this email" had nowhere for the reply to go: it
 * reached the sending address, which nobody reads, or no one at all.
 */
final class AReplyReachesSomeoneTest extends TestCase
{
    use RefreshDatabase;

    /** Replies went to the first address of the team's list, a person's own Gmail when it was unset. */
    public function test_a_pro_who_replies_about_their_verification_reaches_the_team(): void
    {
        $pro = User::factory()->create(['first_name' => 'Dana', 'is_contractor' => true]);
        config(['mail.admin_recipients' => ['dana.personal@example.test', 'team@example.test']]);
        $team = 'support@hometownworkforce.com';

        $rejected = new ContractorRejectedMail($pro, 'The license photo is too blurry to read.');
        $this->assertTrue($rejected->hasReplyTo($team));
        $this->assertStringContainsString('Reply to this email', $rejected->render());

        $this->assertTrue(new ContractorCompleteProfileMail($pro)->hasReplyTo($team));
    }

    /** .env.example leaves the address empty; read as an address, every Reply-To would be blank. */
    public function test_an_empty_support_address_in_the_env_is_the_published_one(): void
    {
        putenv('MAIL_SUPPORT_ADDRESS=');
        $_ENV['MAIL_SUPPORT_ADDRESS'] = $_SERVER['MAIL_SUPPORT_ADDRESS'] = '';
        try {
            $this->assertSame('support@hometownworkforce.com', data_get(require config_path('mail.php'), 'support_address'));
        } finally {
            putenv('MAIL_SUPPORT_ADDRESS');
            unset($_ENV['MAIL_SUPPORT_ADDRESS'], $_SERVER['MAIL_SUPPORT_ADDRESS']);
        }
    }

    public function test_a_request_with_only_a_phone_does_not_say_to_reply(): void
    {
        $pro = User::factory()->create(['is_contractor' => true]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $lead = Lead::create([
            'company_id' => $company->id, 'first_name' => 'Maria', 'last_name' => 'Lopez', 'phone_e164' => '+16015550143',
            'service_type' => 'Gate repair', 'description' => 'The gate will not latch.', 'source' => 'booking_page',
        ]);

        $html = new BookingPageRequestMail($lead, $company)->render();

        $this->assertStringNotContainsString('Reply to this email', $html);
        $this->assertStringContainsString('Call or text them at the number below.', $html);
    }

    public function test_an_invoice_from_a_business_with_no_address_does_not_say_to_reply(): void
    {
        $owner = User::factory()->create(['email' => 'offplatform+company1@hometown.local']);
        $company = Company::create(['owner_id' => $owner->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $invoice = Invoice::create([
            'number' => 'INV-2026-0001', 'company_id' => $company->id, 'user_id' => User::factory()->create()->id,
            'status' => Invoice::STATUS_ISSUED, 'subtotal' => 180, 'tax' => 0, 'total' => 180, 'amount' => 180, 'currency' => 'USD',
        ]);

        $html = new InvoiceIssuedMail($invoice)->render();

        $this->assertStringNotContainsString('reply to this email', $html);
        $this->assertStringContainsString('Pay Whitfield Fence &amp; Deck the way you arranged with them.', $html);
    }
}
