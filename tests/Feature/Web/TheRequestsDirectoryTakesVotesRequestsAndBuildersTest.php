<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Http\Support\RequestedPlugins;
use App\Http\Support\StoreShowcase;
use App\Mail\PluginRequestBuilderMail;
use App\Mail\PluginRequestSubmittedMail;
use App\Models\Store\PluginRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Override;
use Tests\TestCase;

/**
 * Jason, 10-nov: the requests site is "central to our marketing plan". It stops being a catalog: people say what they
 * want, ask for what is missing, and developers say they will build one. 11-nov: his two ideas, an AI that answers the
 * phone and photos that show the new item in place, lead what developers see.
 */
final class TheRequestsDirectoryTakesVotesRequestsAndBuildersTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['honeypot.enabled' => false]);
        Mail::fake();
    }

    public function test_a_vote_counts_once_per_person(): void
    {
        $this->postJson('/requests/quickbooks-sync/vote')->assertOk()->assertJson(['votes' => 1, 'voted' => true]);
        $this->postJson('/requests/quickbooks-sync/vote')->assertOk()->assertJson(['votes' => 1]);
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->postJson('/requests/quickbooks-sync/vote')->assertJson(['votes' => 2]);

        $this->getJson('/requests/feed')->assertOk()->assertJsonPath('votes.quickbooks-sync', 2)->assertJsonPath('voted', ['quickbooks-sync']);
    }

    public function test_a_vote_for_something_nobody_asked_for_is_refused(): void
    {
        $this->postJson('/requests/not-a-request/vote')->assertNotFound();
    }

    public function test_a_new_request_waits_for_the_team_and_shows_once_approved(): void
    {
        $this->postJson('/requests', [
            'name' => 'Gate code reminders',
            'text' => 'Text the pro the gate code the morning of the job.',
            'side' => 'pros',
            'kind' => 'plugin',
            'category' => 'Scheduling & Dispatch',
            'requester_name' => 'Dana',
            'requester_email' => 'dana@example.test',
        ])->assertCreated()->assertJson(['sent' => true]);

        $row = PluginRequest::query()->sole();
        $this->assertSame([PluginRequest::PENDING, 'gate-code-reminders'], [$row->status, $row->slug]);
        $this->assertNull(RequestedPlugins::find('gate-code-reminders'), 'nothing shows before the team approves it');
        Mail::assertQueued(PluginRequestSubmittedMail::class);

        $this->get(URL::temporarySignedRoute('public-requests.moderate', now()->addDay(), ['pluginRequest' => $row->id, 'decision' => 'reject']).'x')->assertForbidden();
        $this->get(URL::temporarySignedRoute('public-requests.moderate', now()->addDay(), ['pluginRequest' => $row->id, 'decision' => 'approve']))->assertOk();

        $this->assertSame(PluginRequest::APPROVED, $row->fresh()?->status);
        $this->getJson('/requests/feed')->assertJsonPath('items.0.slug', 'gate-code-reminders');
        $this->get('/requests/gate-code-reminders')->assertOk()->assertSee('Gate code reminders', false);
    }

    public function test_a_request_with_a_curated_name_gets_its_own_slug(): void
    {
        $this->postJson('/requests', ['name' => 'QuickBooks Sync', 'text' => 'Two-way sync with QuickBooks Online, please.', 'side' => 'pros', 'kind' => 'plugin', 'requester_name' => 'Dana', 'requester_email' => 'dana@example.test'])->assertCreated();

        $this->assertSame('quickbooks-sync-2', PluginRequest::query()->sole()->slug);
    }

    public function test_a_developer_taking_a_request_reaches_the_team(): void
    {
        $this->postJson('/requests/see-it-in-place/build', ['name' => 'Ari Dev', 'email' => 'ari@example.test', 'link' => 'https://github.com/ari', 'note' => 'I did AR for a furniture store.'])
            ->assertCreated()->assertJson(['sent' => true, 'builders' => 1]);

        Mail::assertQueued(PluginRequestBuilderMail::class, static fn (PluginRequestBuilderMail $mail): bool => $mail->requestName === 'See It In Place');
        $this->getJson('/requests/feed')->assertJsonPath('builders.see-it-in-place', 1);
    }

    public function test_each_request_has_its_own_page_to_share(): void
    {
        $this->get('/requests/ai-phone-receptionist')
            ->assertOk()
            ->assertSee('data-page="request-detail"', false)
            ->assertSee('<link rel="canonical" href="'.url('/requests/ai-phone-receptionist').'"', false)
            ->assertSee('AI Phone Receptionist', false);
        $this->get('/requests/nobody-asked-for-this')->assertNotFound();
    }

    public function test_the_forms_carry_the_spam_check(): void
    {
        config(['honeypot.enabled' => true]);

        $this->get('/requests')->assertSee('data-honeypot', false)->assertSee('valid_from_field', false);
        $this->get('/requests/see-it-in-place')->assertSee('data-honeypot', false)->assertSee('valid_from_field', false);
    }

    public function test_jasons_two_ideas_lead_what_developers_see(): void
    {
        $names = array_column(StoreShowcase::opportunities(), 'name');

        $this->assertSame(['AI Phone Receptionist', 'See It In Place'], array_slice($names, 0, 2));
        $this->get('/developers')->assertOk()->assertSee('AI Phone Receptionist', false);
    }
}
