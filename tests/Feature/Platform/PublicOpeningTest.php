<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Models\Platform\ApiPublicOpening;
use App\Models\User;
use App\Services\Platform\PublicOpening;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\Feature\Platform\Portal\PortalHelpers;
use Tests\TestCase;

/** platform:open-public opens the API after the load test: anyone signs up and reaches priced with a test key, with no allowlist. */
final class PublicOpeningTest extends TestCase
{
    use PlatformHelpers;
    use PortalHelpers;
    use RefreshDatabase;

    private string $report = '';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
        Mail::fake();
        config(['platform.self_signup' => false, 'platform.beta.require_allowlist' => true]);
        $this->report = 'storage/framework/testing/e3-k6-'.uniqid().'.md';
        config(['platform.opening.load_test_report' => $this->report]);
    }

    #[Override]
    protected function tearDown(): void
    {
        @unlink(base_path($this->report));
        parent::tearDown();
    }

    public function test_it_will_not_open_without_the_load_test_report(): void
    {
        $this->command('platform:open-public', ['--force' => true])->expectsOutputToContain('Run k6 before opening')->assertFailed();
        $this->assertSame(0, ApiPublicOpening::query()->count());
    }

    public function test_once_open_a_stranger_signs_up_and_reaches_priced_with_a_test_key(): void
    {
        $this->command('platform:open-public', ['--force' => true])->assertFailed();
        $this->writeReport();
        $this->command('platform:open-public', ['--force' => true])->expectsOutputToContain('The API is open')->assertSuccessful();

        $this->post($this->portalUrl('/register'), [
            'account_type' => 'developer', 'first_name' => 'Ada', 'last_name' => 'Ruiz', 'email' => 'ada@example.com',
            'phone' => '+16015550123', 'password' => 'correct horse battery', 'password_confirmation' => 'correct horse battery',
        ])->assertRedirect('/verify-email');
        $this->actingAs(User::query()->where('email', 'ada@example.com')->firstOrFail());
        $secret = $this->str($this->portal('POST', '/portal/api/developer/signup', ['name' => 'Ada Fences', 'region' => 'US-MS', 'locale' => 'en-US', 'billing_email' => 'ada@example.com', 'accept_terms' => true])->assertCreated()->json('secret'));

        $this->estimate($secret, ['input' => ['text' => 'sandbox:priced']])->assertOk()->assertJsonPath('status', 'priced')->assertJsonPath('environment', 'test');
        $this->assertFalse(resolve(PublicOpening::class)->requiresAllowlist());
    }

    public function test_undo_goes_back_to_the_private_beta_and_both_runs_are_kept(): void
    {
        $this->writeReport();
        $this->command('platform:open-public', ['--force' => true])->assertSuccessful();
        $this->command('platform:open-public')->expectsOutputToContain('has been open since')->assertSuccessful();
        $this->command('platform:open-public', ['--undo' => true])->expectsOutputToContain('Back to the private beta')->assertSuccessful();

        $opening = resolve(PublicOpening::class);
        $this->assertFalse($opening->selfSignup());
        $this->assertTrue($opening->requiresAllowlist());
        $this->assertInstanceOf(Carbon::class, ApiPublicOpening::query()->sole()->closed_at);
        $this->actingAs(User::factory()->create())->get($this->portalUrl('/portal/developer/signup'))->assertNotFound();
    }

    public function test_asking_first_and_taking_a_no(): void
    {
        $this->writeReport();
        $this->command('platform:open-public')->expectsConfirmation('Anyone will be able to open an account and make live keys without an IP allowlist. Open now?', 'no')->assertFailed();
        $this->assertSame(0, ApiPublicOpening::query()->count());
    }

    private function writeReport(): void
    {
        @mkdir(dirname(base_path($this->report)), 0o755, true);
        file_put_contents(base_path($this->report), "# k6\n");
    }
}
