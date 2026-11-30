<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Mail\InvoiceIssuedMail;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use App\Support\Timezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

/**
 * The invoice form told the pro "they'll receive the invoice at this email", and nothing sent it. A due date of today
 * was refused in the evening, because it was compared with the date in UTC, and the email named the day before the one
 * the pro picked.
 */
final class AnInvoiceReachesTheCustomerTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->pro = User::factory()->create(['is_contractor' => true, 'active_profile' => 'contractor', 'first_name' => 'Dana']);
        $company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $company->forceFill(['business_email' => 'office@whitfieldfence.test'])->save();
    }

    public function test_the_customer_is_emailed_a_link_to_the_pdf(): void
    {
        // 8 p.m. in Mississippi, already the next day in UTC.
        $this->travelTo(Date::parse('2026-09-25 20:00', Timezone::BUSINESS));

        $response = $this->actingAs($this->pro)->postJson('/portal/contractor/invoices', [
            'client_email' => 'maria@example.test', 'client_first_name' => 'Maria',
            'due_at' => '2026-09-25',
            'items' => [['description' => 'Gate repair', 'quantity' => 1, 'unit_price' => 180]],
        ])->assertOk()->assertJsonPath('emailed_to', 'maria@example.test');

        $invoice = Invoice::sole();
        $link = null;
        Mail::assertQueued(InvoiceIssuedMail::class, function (InvoiceIssuedMail $mail) use ($invoice, &$link): bool {
            preg_match('#href="([^"]*/invoices/'.$invoice->id.'/pdf[^"]*)"#', html_entity_decode($mail->render()), $m);
            $link = $m[1] ?? null;

            // The day the pro picked, not the evening before it in UTC.
            return $mail->hasTo('maria@example.test') && $mail->hasReplyTo('office@whitfieldfence.test')
                && str_contains($mail->render(), 'due Fri, Sep 25, 2026');
        });
        $this->assertNotNull($link, 'the email links to the PDF');
        // The PDF names the same day as the email.
        $pdf = view('pdf.invoice', ['invoice' => $invoice->fresh()])->render();
        $this->assertStringContainsString('Sep 25, 2026', $pdf);
        $this->assertStringNotContainsString('Sep 26, 2026', $pdf);
        // The email asks the customer to choose a password without carrying their address in the link.
        Mail::assertQueued(InvoiceIssuedMail::class, fn (InvoiceIssuedMail $mail): bool => str_contains($mail->render(), 'href="'.route('password.request').'"')
            && ! str_contains($mail->render(), 'maria%40example.test'));
        $this->assertSame($response->json('invoice.id'), $invoice->id);

        $this->app['auth']->forgetGuards();
        $this->get($link)->assertOk();
        $this->get(url('/invoices/'.$invoice->id.'/pdf'))->assertForbidden();
    }
}
