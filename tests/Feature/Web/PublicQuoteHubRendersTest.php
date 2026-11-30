<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Enums\QuoteStatus;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Quote;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every quote email links to /q/{token} (`QuoteSentMail`). That route rendered an Inertia page with no root view and
 * answered 500 "View [app] not found": the customer never saw the quote. It now serves the quote page and records the
 * view; /hub/quote/{token} redirects to it.
 */
final class PublicQuoteHubRendersTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_link_in_the_quote_email_opens_the_quote(): void
    {
        $this->withoutVite();
        $quote = $this->quote();

        $this->get('/q/'.$quote->approval_token)->assertOk()->assertSeeHtml('data-page="public-quote"')->assertSee($quote->number)->assertSeeHtml('&quot;name&quot;:&quot;Maria&quot;');

        $this->assertSame(QuoteStatus::Viewed, $quote->refresh()->status, 'the contractor still learns it was opened');
    }

    public function test_an_expired_quote_says_so_and_an_unknown_one_is_not_found(): void
    {
        $this->withoutVite();
        // A fixed moment: "yesterday" at 03:00 UTC is still today in Mississippi.
        $this->travelTo(CarbonImmutable::parse('2026-10-02 12:00', 'America/Chicago'));
        $expired = $this->quote(['valid_until' => '2026-10-01']);

        $this->get('/q/'.$expired->approval_token)->assertStatus(410);
        $this->get('/q/'.str_repeat('x', 64))->assertNotFound();
    }

    /**
     * @param  array<string, string>  $overrides
     */
    private function quote(array $overrides = []): Quote
    {
        $owner = User::create([
            'first_name' => 'Pro', 'last_name' => 'Owner', 'email' => uniqid('o').'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);
        $company = Company::create(['owner_id' => $owner->id, 'name' => 'Whitfield Fence', 'is_active' => true]);
        $customer = Customer::create(['company_id' => $company->id, 'first_name' => 'Maria', 'email' => 'maria@example.test']);

        return tap(new Quote, fn (Quote $model): bool => $model->forceFill($overrides + [
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'status' => QuoteStatus::Sent->value,
            'total_cents' => 180000,
        ])->save());
    }
}
