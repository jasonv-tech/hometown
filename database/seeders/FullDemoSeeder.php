<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ActivityEntry;
use App\Models\Appointment;
use App\Models\CallIntakeEvent;
use App\Models\ChatMessage;
use App\Models\ChatParticipant;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\ContractorConnection;
use App\Models\CrmTask;
use App\Models\Customer;
use App\Models\Deal;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\JobReferral;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\Models\Review;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\UserQuest;
use App\Models\UserRank;
use App\Support\Typed;
use Database\Seeders\Demo\SeedsTheBook;
use Database\Seeders\Demo\SeedsTheConversations;
use Database\Seeders\Demo\SeedsTheNetwork;
use Database\Seeders\Demo\SeedsThePlatform;
use Database\Seeders\Demo\SeedsTheWork;
use Database\Seeders\Demo\TidiesTheDemoForScreens;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use LogicException;

final class FullDemoSeeder extends Seeder
{
    use SeedsTheBook;
    use SeedsTheConversations;
    use SeedsTheNetwork;
    use SeedsThePlatform;
    use SeedsTheWork;
    use TidiesTheDemoForScreens;

    private ?User $demoUser = null;

    private ?Company $demoCompany = null;

    /** @var non-empty-list<string> */
    private array $serviceTypes = [
        'Plumbing', 'Electrical', 'HVAC', 'Roofing', 'Painting',
        'Landscaping', 'Carpentry', 'Flooring', 'General Handyman',
        'Pressure Washing', 'Gutter Cleaning', 'Deck Building',
    ];

    /** @var non-empty-list<string> */
    private array $firstNames = [
        'James', 'Mary', 'Robert', 'Patricia', 'John', 'Jennifer', 'Michael', 'Linda',
        'David', 'Elizabeth', 'William', 'Barbara', 'Richard', 'Susan', 'Joseph', 'Jessica',
        'Thomas', 'Sarah', 'Christopher', 'Karen', 'Daniel', 'Lisa', 'Matthew', 'Nancy',
        'Anthony', 'Betty', 'Mark', 'Margaret', 'Donald', 'Sandra', 'Steven', 'Ashley',
        'Andrew', 'Dorothy', 'Paul', 'Kimberly', 'Joshua', 'Emily', 'Kenneth', 'Donna',
        'Kevin', 'Michelle', 'Brian', 'Carol', 'George', 'Amanda', 'Timothy', 'Melissa',
        'Ronald', 'Deborah',
    ];

    /** @var non-empty-list<string> */
    private array $lastNames = [
        'Smith', 'Johnson', 'Williams', 'Brown', 'Jones', 'Garcia', 'Miller', 'Davis',
        'Rodriguez', 'Martinez', 'Hernandez', 'Lopez', 'Gonzalez', 'Wilson', 'Anderson',
        'Thomas', 'Taylor', 'Moore', 'Jackson', 'Martin', 'Lee', 'Perez', 'Thompson',
        'White', 'Harris', 'Sanchez', 'Clark', 'Ramirez', 'Lewis', 'Robinson',
    ];

    public function run(): void
    {
        // It deletes the demo business's data before writing it again, and its account signs in
        // with "password": only a developer's own database or the tests', never staging.
        if (! app()->environment(['local', 'testing'])) {
            $this->command->error('The demo data is for local databases only.');

            return;
        }

        $this->setupUser();
        $this->setupCompany();

        // Clean previous demo data so the seeder is re-runnable
        $this->cleanPreviousData();

        $listings = $this->seedListings();
        $customers = $this->seedCustomers(50);
        $this->seedLeads(25);
        $this->seedDeals($customers, 18);
        $this->seedQuotes($customers, $listings, 15);
        $appointments = $this->seedAppointments($listings, $customers, 35);
        $invoices = $this->seedInvoices($appointments, 25);
        $this->seedPayments($invoices, $customers, 18);
        $this->seedTasks(25);
        $this->seedChatThreads($appointments);
        $this->seedReviews($appointments, 12);
        $this->seedQuests(8);
        $this->seedUserRank();
        $this->seedActivityEntries($customers, 40);

        // Client-side data
        $fakeCompanies = $this->seedFakeContractorCompanies(3);
        $this->seedClientAppointments($fakeCompanies, $listings, 8);
        $this->seedClientInvoices($fakeCompanies, 5);
        $this->seedContractorConnections($fakeCompanies, 5);
        $this->seedJobReferrals($appointments, $fakeCompanies, 3);
        $this->seedPayouts(3);

        // Admin data, spread across all companies so admin charts have variety
        $this->seedSupportTickets(20);
        $this->seedCallIntakeEvents(60);
        $this->seedPendingContractors(8);
        $this->seedPlatformWideAppointments(400);
        $this->seedHistoricalPayments(150);
        $this->tidyForScreens();

        $this->command->info("FullDemoSeeder complete for user #{$this->user()->id} ({$this->user()->email}), company #{$this->company()->id}");
    }

    private function setupUser(): void
    {
        // The account the demo is built on, made if the database doesn't have it yet. Only a
        // local database ever has it (run() refuses anywhere else), so its password is the one
        // everyone expects there.
        $this->demoUser = User::firstOrCreate(
            ['email' => 'demo@wfskills.local'],
            ['first_name' => 'Sam', 'last_name' => 'Carter', 'password' => Hash::make('password')],
        );

        $this->user()->update([
            'is_contractor' => true,
            'contractor_status' => 'approved',
            'contractor_verification_status' => 'verified',
            'contractor_account_status' => 'active',
            'verification_reviewed_at' => now(),
            'is_dual_profile' => true,
            'active_profile' => 'contractor',
            'portal_v2_enabled' => true,
            'is_active' => true,
            'email_verified_at' => $this->user()->email_verified_at ?? now(),
            // A number from the range kept for fiction, (228) 555-0100.
            'phone' => Typed::filled($this->user()->phone) ?? '+12285550100',
        ]);

        // Set up already, so the demo opens on the portal and not on the first-run steps.
        $this->user()->onboardingProgress()->updateOrCreate(
            ['user_id' => $this->user()->id],
            ['profile_type' => 'contractor', 'is_completed' => true],
        );
    }

    private function setupCompany(): void
    {
        $this->demoCompany = Company::firstOrCreate(
            ['owner_id' => $this->user()->id],
            [
                // Where the business works, the Mississippi Gulf Coast, under a name that is nobody's.
                'name' => 'Gulf Coast Home Services',
                'zipcode' => '39530',
                'service_area' => 'Biloxi, MS',
                'primary_specialty' => 'Essential Trades',
                'service_radius_km' => 50.0,
                'funds' => 3250.00,
                'sales' => 47800.00,
                'revenue' => 38500.00,
                'withdrawals' => 12000.00,
                'is_active' => true,
                'hourly_rate' => 85.00,
                'latitude' => 30.3960,
                'longitude' => -88.8853,
            ],
        );
    }

    private function cleanPreviousData(): void
    {
        $companyId = $this->company()->id;
        $userId = $this->user()->id;

        self::cleanSales($companyId, $userId);

        self::cleanThreadsAndJobs($userId, $companyId);

        Deal::where('company_id', $companyId)->delete();
        Lead::where('company_id', $companyId)->delete();
        CrmTask::where('company_id', $companyId)->delete();
        ActivityEntry::where('company_id', $companyId)->delete();
        Customer::where('company_id', $companyId)->forceDelete();
        Payout::where('user_id', $userId)->delete();
        UserQuest::where('user_id', $userId)->delete();
        UserRank::where('user_id', $userId)->delete();

        self::cleanPlatformDemo($userId);

        $this->command->info('Cleaned previous demo data.');
    }

    /**
     * The demo business's quotes, invoices, payments and reviews.
     *
     * @param  int<0, max>  $companyId
     * @param  int<0, max>  $userId
     */
    private static function cleanSales(int $companyId, int $userId): void
    {
        // Delete in dependency order (children first). Rows that soft-delete go for good: a
        // soft-deleted customer kept its email, and the second run stopped on the unique key.
        QuoteItem::whereIn('quote_id', Quote::where('company_id', $companyId)->pluck('id'))->delete();
        Quote::where('company_id', $companyId)->delete();

        InvoiceItem::whereIn('invoice_id', Invoice::where('company_id', $companyId)->pluck('id'))->delete();
        Payment::where('company_id', $companyId)->delete();
        Invoice::where('company_id', $companyId)->delete();

        Review::where('user_id', $userId)
            ->where('reviewable_type', Appointment::class)
            ->whereIn('reviewable_id', Appointment::where('company_id', $companyId)->pluck('id'))
            ->delete();
        Review::whereIn('user_id', User::where('email', 'like', 'demo_customer_%@demo.wf')->pluck('id'))->delete();
    }

    /**
     * The demo user's chats, referrals, connections and jobs, the fake companies' jobs included.
     *
     * @param  int<0, max>  $userId
     * @param  int<0, max>  $companyId
     */
    private static function cleanThreadsAndJobs(int $userId, int $companyId): void
    {
        // Clean chat threads for this user
        $threadIds = ChatThread::where('origin_type', User::class)->where('origin_id', $userId)->pluck('id');
        $apptThreadIds = ChatThread::whereIn('origin_type', [Appointment::class, (new Appointment)->getMorphClass()])
            ->whereIn('origin_id', Appointment::where('company_id', $companyId)->pluck('id'))
            ->pluck('id');
        $allThreadIds = $threadIds->merge($apptThreadIds);
        ChatMessage::whereIn('thread_id', $allThreadIds)->delete();
        ChatParticipant::whereIn('thread_id', $allThreadIds)->delete();
        ChatThread::whereIn('id', $allThreadIds)->forceDelete();

        JobReferral::where('from_user_id', $userId)->delete();
        ContractorConnection::where('user_id', $userId)->delete();

        Appointment::where('company_id', $companyId)->forceDelete();
        // Also delete client-side appointments (from fake companies)
        $fakeUserIds = User::where('email', 'like', 'fake_contractor_%@demo.wf')->pluck('id');
        $fakeCompanyIds = Company::whereIn('owner_id', $fakeUserIds)->pluck('id');
        Appointment::where('user_id', $userId)->whereIn('company_id', $fakeCompanyIds)->forceDelete();
        InvoiceItem::whereIn('invoice_id', Invoice::where('user_id', $userId)->whereIn('company_id', $fakeCompanyIds)->pluck('id'))->delete();
        Invoice::where('user_id', $userId)->whereIn('company_id', $fakeCompanyIds)->delete();
    }

    /**
     * What the admin panel's demo rows left: tickets, calls, pending pros, platform jobs and payments.
     *
     * @param  int<0, max>  $userId
     */
    private static function cleanPlatformDemo(int $userId): void
    {
        // Clean admin demo data
        SupportMessage::whereIn('ticket_id', SupportTicket::where('subject', 'like', '[DEMO]%')->pluck('id'))->delete();
        SupportTicket::where('subject', 'like', '[DEMO]%')->delete();
        CallIntakeEvent::where('rep_user_id', $userId)->delete();
        DB::table('call_drafts')->where('rep_user_id', $userId)->delete();
        User::withTrashed()->where('email', 'like', 'pending_contractor_%@demo.wf')->forceDelete();
        // Clean platform-wide demo appointments (identified by the details prefix)
        Appointment::where('details', 'like', 'Platform appointment —%')->delete();
        // Clean historical fake payments (identified by provider_payment_id prefix)
        Payment::where('provider_payment_id', 'like', 'pi_hist_%')->delete();
    }

    /**
     * A Mississippi number in 555-0100 to 555-0199, the range kept for fiction:
     * a demo screenshot never shows a number someone answers.
     */
    private function fictionalPhone(int $n, string $area = '601'): string
    {
        return '+1'.$area.'55501'.str_pad((string) $n, 2, '0', STR_PAD_LEFT);
    }

    // Client-side data Admin data

    private function user(): User
    {
        return $this->demoUser ?? throw new LogicException('The demo account is made before anything else.');
    }

    private function company(): Company
    {
        return $this->demoCompany ?? throw new LogicException('The demo business is made before anything else.');
    }

    /** @param  non-empty-list<string>  $from */
    private function pick(array $from): string
    {
        return $from[array_rand($from)];
    }
}
