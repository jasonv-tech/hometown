<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Actions\Crm\SendCampaignAction;
use App\Contracts\Services\EmailProviderContract;
use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Models\Company;
use App\Models\Customer;
use App\Models\EmailMessage;
use App\Models\EmailTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CampaignDoubleSendTest extends TestCase
{
    use RefreshDatabase;

    private int $emailCalls = 0;

    public function test_send_delivers_once_and_marks_recipient_sent(): void
    {
        $this->fakeEmailProvider();
        $campaign = $this->makeCampaign(CampaignStatus::Draft->value);

        resolve(SendCampaignAction::class)->execute($campaign);

        $this->assertSame(1, $this->emailCalls);
        $this->assertSame(CampaignStatus::Sent->value, $campaign->refresh()->status->value);
        $this->assertSame('sent', $campaign->recipients()->firstOrFail()->status);
    }

    public function test_second_send_does_not_deliver_again(): void
    {
        $this->fakeEmailProvider();
        $campaign = $this->makeCampaign(CampaignStatus::Draft->value);

        resolve(SendCampaignAction::class)->execute($campaign);
        resolve(SendCampaignAction::class)->execute($this->reloaded($campaign));

        $this->assertSame(1, $this->emailCalls);
    }

    public function test_already_sending_campaign_is_not_reclaimed(): void
    {
        $this->fakeEmailProvider();
        $campaign = $this->makeCampaign(CampaignStatus::Sending->value);

        resolve(SendCampaignAction::class)->execute($campaign);

        $this->assertSame(0, $this->emailCalls);
    }

    private function fakeEmailProvider(): void
    {
        $this->emailCalls = 0;
        $mock = $this->createMock(EmailProviderContract::class);
        $mock->method('send')->willReturnCallback(function (): EmailMessage {
            $this->emailCalls++;

            return new EmailMessage;
        });
        $this->app->instance(EmailProviderContract::class, $mock);
    }

    private function makeCampaign(string $status): Campaign
    {
        $owner = User::factory()->create();
        $company = Company::create(['owner_id' => $owner->id, 'name' => 'Co', 'is_active' => true]);
        $template = EmailTemplate::create([
            'company_id' => $company->id,
            'key' => 'welcome',
            'name' => 'Welcome',
            'subject_line' => 'Hi',
            'body_markdown' => 'Hello {{first_name}}',
        ]);
        $campaign = Campaign::create([
            'company_id' => $company->id,
            'name' => 'Blast',
            'channel' => 'email',
            'email_template_id' => $template->id,
            'status' => $status,
        ]);
        $customer = Customer::create([
            'company_id' => $company->id,
            'first_name' => 'Jane',
            'email' => 'jane@example.test',
            'email_opt_in' => true,
        ]);
        CampaignRecipient::create([
            'campaign_id' => $campaign->id,
            'customer_id' => $customer->id,
            'email' => 'jane@example.test',
            'status' => 'pending',
        ]);

        return $campaign;
    }
}
