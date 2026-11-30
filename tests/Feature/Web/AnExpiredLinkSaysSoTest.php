<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * The link to an invoice's PDF lasts 120 days, and the customer who opens it
 * later has no account. The page it landed on said "Your account doesn't have
 * access to it", and sent them to a help center with nothing to write from.
 */
final class AnExpiredLinkSaysSoTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_expired_invoice_link_says_it_may_have_expired(): void
    {
        $pro = User::factory()->create(['is_contractor' => true]);
        $invoice = Invoice::create([
            'number' => 'INV-0001', 'company_id' => Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true])->id,
            'user_id' => User::factory()->create()->id, 'status' => Invoice::STATUS_ISSUED, 'issued_at' => now(), 'due_at' => now()->addDays(14),
            'subtotal' => 100, 'tax' => 0, 'total' => 100, 'amount' => 100, 'currency' => 'USD',
        ]);
        $link = URL::temporarySignedRoute('invoices.pdf.link', now()->addDay(), ['invoice' => $invoice->id]);

        $this->travel(2)->days();

        $this->get($link)->assertForbidden()->assertSeeHtml('may have expired: ask whoever sent it for a new one')
            ->assertSee('write to support@hometownworkforce.com')
            ->assertDontSee('Your account')
            ->assertDontSee('write to us from the help center');
    }
}
