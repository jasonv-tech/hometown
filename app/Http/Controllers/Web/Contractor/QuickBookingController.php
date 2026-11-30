<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Actions\Appointments\PutAJobOnTheProsCalendarAction;
use App\Actions\Crm\CreateCustomerAction;
use App\Contracts\Pricing\DescribedJobPricingContract;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Services\AvailabilityService;
use App\Support\Phone;
use App\Support\QuickEstimate;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Throwable;

final class QuickBookingController extends Controller
{
    private const array STORE_RULES = [
        'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
        'customer_name' => ['nullable', 'string', 'max:200'],
        'customer_email' => ['nullable', 'email', 'max:255'],
        'customer_phone' => ['nullable', 'string', 'max:30'],
        'service_type' => ['required', 'string', 'max:120'],
        'description' => ['nullable', 'string', 'max:2000'],
        'scheduled_at' => ['required', 'date'],
        'duration_minutes' => ['nullable', 'integer', 'min:15', 'max:1440'],
        'price' => ['nullable', 'numeric', 'min:0'],
        // Homie's range, when the pro let Homie estimate: kept with the price it suggested.
        'price_min' => ['nullable', 'numeric', 'min:0'],
        'price_max' => ['nullable', 'numeric', 'min:0', 'gte:price_min'],
        'notes' => ['nullable', 'string', 'max:2000'],
    ];

    /**
     * Show the Quick Schedule wizard page.
     */
    public function index(Request $request): View
    {
        $company = $this->actor($request)->companies()->first();
        $recentCustomers = $company instanceof Company ? $company->customers()
            ->select(['id', 'first_name', 'last_name', 'email', 'phone_e164'])
            ->latest('last_contact_at')
            ->limit(10)
            ->get()
            ->map(static fn (Customer $c): array => ['id' => $c->id, 'full_name' => trim($c->first_name.' '.$c->last_name), 'email' => $c->email, 'phone_e164' => $c->phone_e164])
            ->values() : [];

        return view('web.portal.contractor.quick-schedule', [
            'recentCustomers' => $recentCustomers,
            // "Schedule" from a customer's page: the link names them by id, the page starts from them.
            'prefillCustomer' => Customer::prefillFor($company?->id, $request->query('customer_id')),
        ]);
    }

    /**
     * The price for the Quick Schedule wizard's "Let AI estimate". The engine first: it reads the measurement, this
     * contractor's rate for the trade and the hours the work takes. More in
     * docs/internal/audit/QuickBookingController.md.
     */
    public function estimate(Request $request): JsonResponse
    {
        Validator::validate($request->all(), [
            'service_type' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        $service = $request->string('service_type')->toString();
        $description = $request->string('description')->toString();

        return response()->json(['success' => true, 'estimate' => $this->engineEstimate($request, $service, $description) ?? QuickEstimate::for($service, $description)]);
    }

    /**
     * Persist the Quick Schedule wizard. Auto-creates the Customer and a one-off Listing (firstOrCreate by company and
     * service type) so the contractor doesn't have to set anything up beforehand.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validInput($request, self::STORE_RULES);

        $user = $this->actor($request);
        $company = $user->companies()->first();
        if (! $company instanceof Company) {
            return response()->json(['error' => 'No company found.'], 422);
        }

        [$customer, $service, $listing] = $this->listingFor($company, $data);

        // The pro's own hours are theirs to fill, but not twice. The full check, with their
        // Google calendar, runs out here: a network call never waits inside a lock.
        $minutes = Typed::int($data['duration_minutes'] ?? null, 60);
        $start = $this->wallClock(Typed::string($data['scheduled_at'] ?? null));
        if (resolve(AvailabilityService::class)->hasConflict($company->id, $start, $start->copy()->addMinutes($minutes), respectWorkingHours: false)) {
            return response()->json(['error' => 'You already have a job at that time. Pick another time.'], 409);
        }

        $appointment = resolve(PutAJobOnTheProsCalendarAction::class)->execute($company, [
            'listing_id' => $listing->id,
            // A customer with no account of their own: the job is filed under the pro, and the CRM record is the customer.
            'user_id' => $customer->user_id ?? $user->id,
            'customer_id' => $customer->id,
            'service_title' => $service,
            'price' => $data['price'] ?? 0,
            'price_min' => $data['price_min'] ?? null,
            'price_max' => $data['price_max'] ?? null,
            'details' => $data['description'] ?? null,
            'ordered_at' => Date::now(),
            'contact_phone' => $customer->phone_e164,
            'status' => 'scheduled',
            'accepted_at' => Date::now(),
        ], $start, $minutes);
        // Another tab took the hour between the look above and this one.
        if (! $appointment instanceof Appointment) {
            return response()->json(['error' => 'You already have a job at that time. Pick another time.'], 409);
        }

        return $this->booked($appointment, $user, $listing, $customer);
    }

    /**
     * The customer, the service and the listing the job is booked under.
     *
     * @param  array<string, mixed>  $data
     * @return array{Customer, string, Listing}
     */
    private function listingFor(Company $company, array $data): array
    {
        $customer = $this->customerFor($company, $data);
        $service = Typed::string($data['service_type'] ?? null);
        // A listing for the service, reused, so contractors need no catalog before scheduling.
        $listing = Listing::query()->firstOrCreate(
            ['company_id' => $company->id, 'title' => $service],
            ['description' => Typed::filled($data['description'] ?? null) ?? 'On-demand '.$service, 'price' => $data['price'] ?? 0, 'rating' => 0, 'upvotes' => 0, 'downvotes' => 0, 'is_sponsored' => false],
        );

        return [$customer, $service, $listing];
    }

    /** The new job, with its customer told, and whether they can be reached. */
    private function booked(Appointment $appointment, User $user, Listing $listing, Customer $customer): JsonResponse
    {
        // The customer hears it: by email with an account, by text in a conversation they
        // already have with the pro's line. The pro put it there and needs no email.
        $notices = resolve(AppointmentNotifier::class);
        $booked = $appointment->refresh()->load(['user', 'company.owner', 'listing', 'customer']);
        $notices->notifyNewService($booked, except: $user);
        $reach = $notices->reach([$booked])[$booked->id] ?? ['has_account' => false, 'reachable' => false];

        return response()->json([
            'success' => true,
            'appointment' => [
                'id' => $appointment->id,
                'scheduled_at' => $appointment->scheduled_at?->toIso8601String(),
                'service' => $listing->title,
                'customer' => trim($customer->first_name.' '.$customer->last_name),
            ],
            // How the customer heard, for the pro's confirmation.
            'told' => $reach['has_account'] ? 'account' : ($reach['reachable'] ? 'text' : null),
            'redirect' => '/portal/contractor/projects',
        ], 201);
    }

    /**
     * The customer picked from the book, or a new one. The book's one rule for who someone already is: the same email,
     * or the same number. A name alone matches nobody, so two customers named only are two.
     *
     * @param  array<string, mixed>  $data
     */
    private function customerFor(Company $company, array $data): Customer
    {
        $picked = Typed::int($data['customer_id'] ?? null);
        $customer = $picked !== 0 ? Customer::query()->where('company_id', $company->id)->find($picked) : null;
        if ($customer instanceof Customer) {
            return $customer;
        }

        $parts = explode(' ', trim(Typed::string($data['customer_name'] ?? null)), 2);
        $phone = Typed::filled($data['customer_phone'] ?? null);

        return resolve(CreateCustomerAction::class)->execute($company->id, [
            'first_name' => Typed::filled($parts[0]) ?? 'Customer',
            'last_name' => $parts[1] ?? null,
            'email' => $data['customer_email'] ?? null,
            // Stored as E.164, the form a text from this customer arrives in.
            'phone_e164' => $phone !== null ? (Phone::toE164($phone) ?? $phone) : null,
            'lifecycle_stage' => 'active',
            'source' => 'quick_schedule',
            'last_contact_at' => Date::now(),
        ]);
    }

    /**
     * A time with no zone is the contractor's wall clock, the business timezone the whole calendar runs on: read as
     * UTC, an eight o'clock job sat at three in the morning. One sent with an offset is honoured as sent.
     */
    private function wallClock(string $raw): Carbon
    {
        $at = preg_match('/(Z|[+-]\d{2}:?\d{2})$/', trim($raw)) === 1 ? Date::parse($raw) : Date::parse($raw, Timezone::BUSINESS);

        return $at->copy()->utc();
    }

    /**
     * The pricing engine's answer, or null when it has none: it declines a trade it cannot recognise or a job with no
     * measurement, and a bare trade name is not a job (classifying "Plumbing" costs a model call to learn it is a
     * category). The rationale is the steps, every line of which adds up: the contractor is about to say it out loud.
     *
     * @return array{min: int, max: int, suggested: int, rationale: string}|null
     */
    private function engineEstimate(Request $request, string $service, string $description): ?array
    {
        if (mb_strlen(trim($description)) < 12) {
            return null;
        }

        try {
            $quote = resolve(DescribedJobPricingContract::class)->quote(trim($service.'. '.trim($description)), $this->actor($request)->companies()->first());
            if ($quote === null) {
                return null;
            }

            return [
                'min' => (int) round($quote->priceMin),
                'max' => (int) round($quote->priceMax),
                'suggested' => (int) round(($quote->priceMin + $quote->priceMax) / 2),
                'rationale' => implode(' · ', $quote->steps),
            ];
        } catch (Throwable $throwable) {
            Log::warning('[QuickSchedule] engine estimate declined', ['error' => $throwable->getMessage()]);

            return null;
        }
    }
}
