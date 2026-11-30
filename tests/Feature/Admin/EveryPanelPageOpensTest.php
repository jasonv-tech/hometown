<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Appointment;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\CallDraft;
use App\Models\Company;
use App\Models\Listing;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Every page in the panel's menu, and the detail pages it links to, opens for an owner. */
final class EveryPanelPageOpensTest extends TestCase
{
    use RefreshDatabase;

    private const array PAGES = [
        '/dashboard/v2', '/dashboard/v2/activities', '/dashboard/v2/admins', '/dashboard/v2/admins/create', '/dashboard/v2/ai-health',
        '/dashboard/v2/appointments', '/dashboard/v2/calendar', '/dashboard/v2/calls/drafts', '/dashboard/v2/calls/new',
        '/dashboard/v2/client-addresses', '/dashboard/v2/contractor-availability', '/dashboard/v2/contractor-calendar',
        '/dashboard/v2/contractors', '/dashboard/v2/guide', '/dashboard/v2/help', '/dashboard/v2/help/new', '/dashboard/v2/listings',
        '/dashboard/v2/listings/create', '/dashboard/v2/notifications', '/dashboard/v2/offer-notices/14d', '/dashboard/v2/offer-notices/3d', '/dashboard/v2/offer-notices/0d',
        '/dashboard/v2/pending-contractors',
        '/dashboard/v2/pipeline', '/dashboard/v2/profile', '/dashboard/v2/rates', '/dashboard/v2/roles',
        '/dashboard/v2/services', '/dashboard/v2/settings', '/dashboard/v2/support', '/dashboard/v2/tasks', '/dashboard/v2/users',
        '/dashboard/v2/verifications', '/dashboard/v2/verifications/profile-changes',
    ];

    public function test_every_page_opens(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => 'super_admin', 'email_verified_at' => now()]);
        $pro = User::factory()->create(['is_contractor' => true, 'contractor_status' => User::CONTRACTOR_STATUS_PENDING]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $customer = User::factory()->create();
        $job = Appointment::create(['company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'scheduled', 'scheduled_at' => now()->addDay(), 'service_title' => 'Gate repair']);
        $listing = Listing::create(['company_id' => $company->id, 'title' => 'Gate repair', 'price' => 180]);
        $ticket = SupportTicket::create(['user_id' => $customer->id, 'subject' => 'Gate still sticks', 'message' => 'It sticks after the repair.', 'priority' => 'medium', 'status' => 'open']);
        $draft = CallDraft::create(['rep_user_id' => $admin->id, 'status' => 'draft', 'idempotency_key' => (string) Str::uuid(), 'phone_e164' => '+16015550123', 'zipcode' => '39047']);
        $category = ArticleCategory::create(['slug' => 'jobs', 'title' => 'Jobs', 'sort_order' => 1]);
        $article = Article::create(['article_category_id' => $category->id, 'slug' => 'close-a-job', 'title' => 'Close a job', 'body_md' => 'Mark it done.', 'language' => 'en', 'author_id' => $admin->id]);

        $details = [
            "/dashboard/v2/appointments/{$job->id}", "/dashboard/v2/contractors/{$pro->id}", "/dashboard/v2/pending-contractors/{$pro->id}",
            "/dashboard/v2/users/{$customer->id}", "/dashboard/v2/customers/{$customer->id}", "/dashboard/v2/listings/{$listing->id}",
            "/dashboard/v2/listings/{$listing->id}/edit", "/dashboard/v2/admins/{$admin->id}/edit", "/dashboard/v2/verifications/{$pro->id}",
            "/dashboard/v2/support/{$ticket->id}", "/dashboard/v2/calls/{$draft->id}", "/dashboard/v2/help/{$article->id}/edit",
        ];

        foreach ([...self::PAGES, ...$details] as $url) {
            $status = $this->actingAs($admin)->get($url)->getStatusCode();
            $this->assertSame(200, $status, "{$url} answered {$status}");
        }
    }
}
