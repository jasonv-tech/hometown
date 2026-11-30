<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Enums\QuoteStatus;
use App\Events\Crm\QuoteApproved;
use App\Mail\Crm\QuoteApprovedMail;
use App\Mail\Crm\QuoteDeclinedMail;
use App\Models\ActivityEntry;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Quote;
use App\Models\QuoteSignature;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\Typed;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use LogicException;
use Override;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * /q/{token} is the page every quote email links to. it put the whole quote, company and customer records in its HTML:
 * the pro's internal notes on the quote, the address it was approved from, the company's funds, sales and revenue, and
 * the customer's churn risk. More in docs/internal/audit/ThePublicQuoteShowsOnlyWhatTheCustomerShouldSeeTest.md.
 */
final class ThePublicQuoteShowsOnlyWhatTheCustomerShouldSeeTest extends TestCase
{
    use RefreshDatabase;

    /** A 1×1 PNG, what the signature pad sends at its smallest. */
    private const string SIGNATURE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private const array INTERNAL = [
        'Padded 20 percent', '198.51.100.23', '81234', '99001', '77002', '0.912', '4455667', 'Haggles on every job',
        'internal_notes', 'approved_ip', 'approved_user_agent', 'funds', 'sales', 'revenue', 'withdrawals',
        'churn_risk', 'health_score', 'lifetime_value', 'notes_summary', 'signed_ip', 'image_path',
    ];

    private ?User $owner = null;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->withoutVite();
    }

    public function test_the_page_carries_nothing_internal(): void
    {
        $quote = $this->quote();

        $html = $this->get('/q/'.$quote->approval_token)->assertOk()->getContent();

        $this->assertNothingInternal((string) $html);
        $this->assertStringContainsString('&quot;token&quot;:&quot;'.$quote->approval_token.'&quot;', (string) $html, 'the page has no token to approve with');
        $this->assertStringContainsString('&quot;name&quot;:&quot;Maria&quot;', (string) $html);
        $this->assertStringContainsString('Whitfield Fence', (string) $html);
    }

    /** A new field reaches the customer only if someone adds it here on purpose. */
    public function test_the_page_carries_exactly_these_fields(): void
    {
        $response = $this->approve($this->quote())->assertOk();

        $this->assertSame([
            'token', 'number', 'state', 'preview', 'issued_at', 'valid_until', 'days_left', 'approved_at', 'declined_at',
            'currency', 'subtotal_cents', 'discount_cents', 'tax_cents', 'tax_rate', 'taxable_cents', 'total_cents', 'deposit_cents', 'terms',
            'company', 'customer', 'items', 'signature',
        ], array_keys($this->arr($response->json('quote'))));
        $this->assertSame(['name', 'logo_url', 'brand_color', 'phone', 'email', 'website'], array_keys($this->arr($response->json('quote.company'))));
        // The owner's own phone and sign-in email stay private, as on every page a customer sees.
        $this->assertNotSame($this->owner()->email, $response->json('quote.company.email'));
        $this->assertSame(['name', 'email'], array_keys($this->arr($response->json('quote.customer'))));
        $this->assertSame(['name', 'signed_at', 'image'], array_keys($this->arr($response->json('quote.signature'))));
    }

    /** "Tax (7%)" under a $1,000 subtotal read as $70; the $21 is on the $300 of taxable lines. */
    public function test_the_tax_comes_with_the_amount_it_is_charged_on(): void
    {
        $quote = $this->quote(['tax_rate' => 0.07]);
        $quote->items()->create(['description' => 'Cedar pickets', 'quantity' => 1, 'unit_price_cents' => 30000, 'line_total_cents' => 30000, 'taxable' => true]);
        $quote->items()->create(['description' => 'Labor', 'quantity' => 1, 'unit_price_cents' => 70000, 'line_total_cents' => 70000, 'taxable' => false]);
        $quote->load('items')->recalculateTotals();

        $response = $this->approve($this->reloaded($quote))->assertOk();

        $this->assertSame(100000, $response->json('quote.subtotal_cents'));
        $this->assertSame(30000, $response->json('quote.taxable_cents'));
        $this->assertSame(2100, $response->json('quote.tax_cents'));
    }

    public function test_the_old_address_redirects_and_can_no_longer_approve(): void
    {
        $quote = $this->quote();

        $this->get('/hub/quote/'.$quote->approval_token)->assertRedirect('/q/'.$quote->approval_token);
        $this->postJson('/hub/quote/'.$quote->approval_token.'/approve', ['signed_by_name' => 'Maria Lopez'])->assertNotFound();
        $this->assertSame(QuoteStatus::Sent, $quote->refresh()->status, 'the old address approved without the status rules');
    }

    public function test_the_customer_approves_it_with_their_signature(): void
    {
        $quote = $this->quote();

        $response = $this->approve($quote)->assertOk()->assertJsonPath('quote.state', 'approved');

        $this->assertNothingInternal((string) $response->getContent());
        $this->assertSame(QuoteStatus::Approved, $quote->refresh()->status);
        $signature = QuoteSignature::where('quote_id', $quote->id)->sole();
        $this->assertSame('Maria Lopez', $signature->signed_by_name);
        Storage::disk('local')->assertExists((string) $signature->image_path);
        $response->assertJsonPath('quote.signature.name', 'Maria Lopez');
        $this->assertStringStartsWith('data:image/png;base64,', Typed::string($response->json('quote.signature.image')));
    }

    /** The link travels by email and never expires; the signature image does not travel with it. */
    public function test_a_later_visit_shows_who_signed_but_not_the_signature(): void
    {
        $quote = $this->quote();
        $this->approve($quote)->assertOk();

        $html = $this->get('/q/'.$quote->approval_token)->assertOk()->getContent();

        $this->assertStringContainsString('&quot;name&quot;:&quot;Maria Lopez&quot;', (string) $html);
        $this->assertStringContainsString('&quot;image&quot;:null', (string) $html);
        $this->assertStringNotContainsString('data:image/png', (string) $html);
    }

    public function test_a_second_tap_gets_the_reason_and_the_approved_quote(): void
    {
        $quote = $this->quote();
        $this->approve($quote)->assertOk();

        $this->approve($quote)
            ->assertStatus(422)
            ->assertJsonPath('message', 'This quote was already approved.')
            ->assertJsonPath('quote.state', 'approved');

        $this->assertSame(1, QuoteSignature::where('quote_id', $quote->id)->count());
        $this->assertCount(1, Storage::disk('local')->allFiles('signatures'), 'the refused signature was written to disk');
    }

    /** Two identical signatures in the same second shared a file; each keeps its own now. */
    public function test_two_signatures_that_look_the_same_keep_their_own_files(): void
    {
        $first = $this->quote();
        $second = $this->quote();

        $this->approve($first)->assertOk();
        $this->approve($second)->assertOk();

        $paths = QuoteSignature::whereIn('quote_id', [$first->id, $second->id])->pluck('image_path')->all();
        $this->assertCount(2, array_unique(array_map(Typed::string(...), $paths)));
        $this->assertCount(2, Storage::disk('local')->allFiles('signatures'));
    }

    /** What runs after the approval (an automation rule, a notice) cannot turn it into an error. */
    public function test_a_listener_that_fails_after_the_approval_does_not_undo_it(): void
    {
        $quote = $this->quote();
        Event::listen(QuoteApproved::class, static fn (): never => throw new RuntimeException('automation down'));

        $this->approve($quote)->assertOk()->assertJsonPath('quote.state', 'approved');
        $this->assertSame(QuoteStatus::Approved, $quote->refresh()->status);
    }

    public function test_someone_on_the_pros_team_sees_a_preview_too(): void
    {
        $quote = $this->quote();
        $crew = User::create([
            'first_name' => 'Crew', 'last_name' => 'Lead', 'email' => uniqid('c').'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);
        TeamMember::create(['company_id' => $quote->company_id, 'user_id' => $crew->id, 'role' => 'dispatcher', 'is_active' => true]);
        $this->actingAs($crew);

        $this->get('/q/'.$quote->approval_token)->assertOk()->assertSeeHtml('&quot;preview&quot;:true');
        $this->approve($quote)->assertForbidden();
        $this->assertNull($quote->refresh()->first_viewed_at);
    }

    public function test_an_approval_that_fails_leaves_no_signature_behind(): void
    {
        $quote = $this->quote();
        ActivityEntry::creating(static fn (): never => throw new RuntimeException('activity store down'));

        $this->approve($quote)->assertServerError();

        $this->assertSame(QuoteStatus::Sent, $quote->refresh()->status);
        $this->assertSame(0, QuoteSignature::where('quote_id', $quote->id)->count());
        $this->assertSame([], Storage::disk('local')->allFiles('signatures'), 'the image of a failed approval stayed on disk');
    }

    public function test_it_refuses_an_approval_without_a_name_or_a_png_signature(): void
    {
        $quote = $this->quote();

        $this->approve($quote, ['signed_by_name' => ''])->assertStatus(422)->assertJsonPath('message', 'Enter your full name.');
        $this->approve($quote, ['signature_image' => ''])->assertStatus(422)->assertJsonPath('message', 'Add your signature before you approve.');
        $this->approve($quote, ['signature_image' => ['not', 'a', 'string']])->assertStatus(422)->assertJsonPath('message', 'Add your signature before you approve.');
        $this->approve($quote, ['signature_image' => 'data:image/png;base64,'.base64_encode('<svg onload="alert(1)"/>')])
            ->assertStatus(422)->assertJsonPath('message', 'Add your signature before you approve.');

        $this->assertSame(QuoteStatus::Sent, $quote->refresh()->status);
        $this->assertSame([], Storage::disk('local')->allFiles('signatures'));
    }

    public function test_the_customer_declines_it(): void
    {
        $quote = $this->quote();

        $this->postJson('/q/'.$quote->approval_token.'/decline', ['reason' => 'Went with someone closer'])
            ->assertOk()->assertJsonPath('quote.state', 'declined');

        $this->assertSame(QuoteStatus::Declined, $quote->refresh()->status);
        $this->approve($quote)->assertStatus(422)->assertJsonPath('message', 'This quote was already declined.');
    }

    public function test_opening_a_quote_already_approved_does_not_reopen_it(): void
    {
        $quote = $this->quote(['status' => QuoteStatus::Approved->value, 'approved_at' => now()]);

        $this->get('/q/'.$quote->approval_token)->assertOk();

        $this->assertSame(QuoteStatus::Approved, $quote->refresh()->status);
        $this->assertNotNull($quote->refresh()->first_viewed_at, 'the view was not recorded');
    }

    public function test_the_pro_opening_their_own_link_sees_a_preview(): void
    {
        $quote = $this->quote();
        $this->actingAs($this->owner());

        $this->get('/q/'.$quote->approval_token)->assertOk()->assertSeeHtml('&quot;preview&quot;:true');
        $this->approve($quote)->assertForbidden();

        $this->assertSame(QuoteStatus::Sent, $quote->refresh()->status, 'the pro opening the link counted as the customer');
        $this->assertNull($quote->refresh()->first_viewed_at);
    }

    public function test_a_quote_is_good_through_its_last_day_in_mississippi(): void
    {
        $quote = $this->quote(['valid_until' => '2026-09-30']);

        $this->travelTo(CarbonImmutable::parse('2026-09-30 20:00', 'America/Chicago'));
        $this->get('/q/'.$quote->approval_token)->assertOk()->assertSeeHtml('&quot;days_left&quot;:0');

        $this->travelTo(CarbonImmutable::parse('2026-10-01 00:00:01', 'America/Chicago'));
        $this->get('/q/'.$quote->approval_token)->assertStatus(410)->assertSeeHtml('&quot;state&quot;:&quot;expired&quot;');
        $this->approve($quote)->assertStatus(422)->assertJsonPath('message', 'This quote expired on September 30, 2026.');
    }

    public function test_a_draft_is_not_public(): void
    {
        $quote = $this->quote(['status' => QuoteStatus::Draft->value]);

        $this->get('/q/'.$quote->approval_token)->assertNotFound();
        $this->approve($quote)->assertNotFound();
        $this->assertNull($quote->refresh()->first_viewed_at);
    }

    /** The customer's answer reached nobody: the events had no listeners and these emails were never sent. */
    public function test_the_pro_hears_the_customers_answer(): void
    {
        Mail::fake();

        $approved = $this->quote();
        $this->approve($approved)->assertOk();
        Mail::assertQueued(QuoteApprovedMail::class, fn (QuoteApprovedMail $mail): bool => $mail->hasTo($this->owner()->email)
            && $mail->quote->is($approved)
            && str_contains(Typed::string($mail->render()), '/portal/contractor/quotes/'.$approved->id));

        $declined = $this->quote();
        $this->postJson('/q/'.$declined->approval_token.'/decline', ['reason' => 'Too far out for us'])->assertOk();
        Mail::assertQueued(QuoteDeclinedMail::class, fn (QuoteDeclinedMail $mail): bool => $mail->hasTo($this->owner()->email)
            && $mail->declineReason === 'Too far out for us');
    }

    /**
     * @param  array<string, CarbonInterface|float|string>  $overrides
     */
    private function quote(array $overrides = []): Quote
    {
        $this->owner = User::create([
            'first_name' => 'Pro', 'last_name' => 'Owner', 'email' => uniqid('o').'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);
        $company = Company::create(['owner_id' => $this->owner()->id, 'name' => 'Whitfield Fence', 'is_active' => true]);
        $company->forceFill(['funds' => 81234.56, 'sales' => 99001.11, 'revenue' => 77002.22])->save();
        $customer = Customer::create(['company_id' => $company->id, 'first_name' => 'Maria', 'email' => 'maria@example.test']);
        $customer->forceFill(['churn_risk' => 0.912, 'lifetime_value_cents' => 4455667, 'notes_summary' => 'Haggles on every job'])->save();

        return tap(new Quote, fn (Quote $model): bool => $model->forceFill($overrides + [
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'status' => QuoteStatus::Sent->value,
            'total_cents' => 180000,
            'internal_notes' => 'Padded 20 percent, she always pushes back',
            'approved_ip' => '198.51.100.23',
        ])->save());
    }

    private function assertNothingInternal(string $body): void
    {
        foreach (self::INTERNAL as $internal) {
            $this->assertStringNotContainsString($internal, $body, "the customer sees {$internal}");
        }
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return TestResponse<Response>
     */
    private function approve(Quote $quote, array $overrides = []): TestResponse
    {
        return $this->postJson('/q/'.$quote->approval_token.'/approve', $overrides + [
            'signed_by_name' => 'Maria Lopez',
            'signature_image' => self::SIGNATURE,
        ]);
    }

    private function owner(): User
    {
        return $this->owner ?? throw new LogicException('The quote is made before its owner is read.');
    }
}
