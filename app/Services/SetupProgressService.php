<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Appointment;
use App\Models\Bookmark;
use App\Models\ClientInvite;
use App\Models\Company;
use App\Models\Listing;
use App\Models\Review;
use App\Models\User;
use App\Support\Typed;

/**
 * Computes the per-user setup-progress checklist that lives in the sidebar and the Quick-Start XP row on the dashboard.
 * Each item answers two questions: 1. Is the user actually done with this step? (live DB lookup, never a flag) 2. Where
 * should the CTA go if they aren't? More in docs/internal/audit/SetupProgressService.md.
 *
 * @phpstan-import-type Projection from ProfileCompletenessService
 */
final readonly class SetupProgressService
{
    public function __construct(private ProfileCompletenessService $completeness) {}

    /**
     * @return array{role: string, items: array<int, array{key: string, label: string, done: bool, href: string}>, completed: int, total: int}
     */
    public function for(User $user): array
    {
        $role = $this->resolveRole($user);
        $projection = $this->completeness->projectFor($user, $role);

        $items = $role === 'contractor'
            ? $this->contractorItems($user, $projection)
            : $this->clientItems($user, $projection);

        $completed = count(array_filter($items, static fn (array $i): bool => (bool) $i['done']));

        return [
            'role' => $role,
            'items' => $items,
            'completed' => $completed,
            'total' => count($items),
        ];
    }

    private function resolveRole(User $user): string
    {
        if (($user->is_contractor !== true)) {
            return 'client';
        }

        if (! $user->is_dual_profile) {
            return 'contractor';
        }

        // Dual-profile users share pages like /portal/account across both portals, so the URL alone can't tell which
        // checklist to show. Trust the surface they're actually in (active_profile, the same signal the access
        // middlewares use), and only fall back to the URL if it's unset.
        if ($user->active_profile === 'contractor') {
            return 'contractor';
        }

        if ($user->active_profile === 'client') {
            return 'client';
        }

        return $this->isInContractorMode() ? 'contractor' : 'client';
    }

    private function isInContractorMode(): bool
    {
        return str_starts_with(request()?->path() ?? '', 'portal/contractor');
    }

    /**
     * @param  Projection  $projection  the pro's profile, read once
     * @return array<int,array{key:string,label:string,done:bool,href:string}>
     */
    private function contractorItems(User $user, array $projection): array
    {
        // Personal and company profile keys live in the same ProfileCompletenessService projection, split here so the
        // two Quick Start items can deep-link separately.
        $personal = $this->smartLink($projection, ['first_name', 'last_name', 'phone'], '/portal/account');
        $companyProfile = $this->smartLink($projection, ['business_name', 'service_area', 'primary_specialty'], '/portal/account?focus=company');
        // Sent for review counts as done: the rest is the team's.
        $verificationSent = in_array($user->contractor_verification_status, [
            User::CONTRACTOR_VERIFICATION_STATUS_UNDER_REVIEW,
            User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED,
        ], true);

        return [
            // First: until the pro is verified, Homie does not book them and invites stay closed.
            ['key' => 'verification', 'label' => 'Verify your identity', 'done' => $verificationSent, 'href' => '/portal/contractor/verification'],
            ['key' => 'profile', 'label' => 'Complete your profile', 'done' => $personal['done'], 'href' => $personal['href']],
            ['key' => 'company-profile', 'label' => 'Complete your business profile', 'done' => $companyProfile['done'], 'href' => $companyProfile['href']],
            ...$this->workItems($user->companies()->first()),
        ];
    }

    /**
     * The steps of the work itself: services, a first customer, a first job and a first review.
     *
     * @return list<array{key: string, label: string, done: bool, href: string}>
     */
    private function workItems(?Company $company): array
    {
        $companyId = $company?->id;
        $hasServices = $companyId !== null && (Listing::where('company_id', $companyId)->exists() || $company->specialtySubtypes()->exists());
        // A first job is the real start; quotes can't be sent from the portal yet.
        $hasFirstJob = $companyId !== null && Appointment::where('company_id', $companyId)->exists();
        // Reviews only mean something once a job is completed, so nothing nags until then. After a completion, "done"
        // requires at least one review.
        $hasCompletedJob = $companyId !== null && Appointment::where('company_id', $companyId)->whereIn('status', ['work_complete', 'completed'])->exists();

        return [
            // The account page opens on the tab named by ?focus=.
            ['key' => 'services', 'label' => 'Add your services', 'done' => $hasServices, 'href' => '/portal/account?focus=services'],
            ['key' => 'invite-customer', 'label' => 'Invite your first customer', 'done' => $companyId !== null && ClientInvite::where('company_id', $companyId)->exists(), 'href' => '/portal/contractor/invites?new=1'],
            ['key' => 'first-job', 'label' => 'Schedule your first job', 'done' => $hasFirstJob, 'href' => $hasFirstJob ? '/portal/contractor/projects' : '/portal/contractor/quick-schedule'],
            ['key' => 'first-review', 'label' => 'Ask for your first review', 'done' => ! $hasCompletedJob || Review::query()->ofCompany((int) $companyId)->exists(), 'href' => '/portal/contractor/reviews?request=1'],
        ];
    }

    /**
     * @param  Projection  $projection  the customer's profile, read once
     * @return array<int,array{key:string,label:string,done:bool,href:string}>
     */
    private function clientItems(User $user, array $projection): array
    {
        $personal = $this->smartLink($projection, ['first_name', 'last_name', 'phone'], '/portal/client/account');
        $address = $this->smartLink($projection, ['service_address', 'zipcode'], '/portal/client/account?focus=address');

        [$hasFirstService, $hasFirstReview, $hasReferral] = $this->clientMilestones($user);

        return [
            [
                'key' => 'profile',
                'label' => 'Complete your profile',
                'done' => $personal['done'],
                'href' => $personal['href'],
            ],
            [
                'key' => 'address',
                'label' => 'Add a service address',
                'done' => $address['done'],
                'href' => $address['href'],
            ],
            [
                'key' => 'first-service',
                'label' => 'Book your first service',
                'done' => $hasFirstService,
                'href' => '/portal/chat?new=1',
            ],
            [
                'key' => 'first-review',
                'label' => 'Rate your first job',
                'done' => $hasFirstReview,
                'href' => '/portal/client/reviews',
            ],
            [
                'key' => 'invite-friend',
                'label' => 'Invite a friend',
                'done' => $hasReferral,
                'href' => '/portal/client/referrals',
            ],
        ];
    }

    /**
     * Whether the client booked, had a job done, reviewed it, and saved a pro.
     *
     * @return array{bool, bool, bool}
     */
    private function clientMilestones(User $user): array
    {
        $hasFirstService = Appointment::where('user_id', $user->id)->exists();

        $hasCompletedService = Appointment::where('user_id', $user->id)
            ->whereIn('status', ['work_complete', 'completed'])
            ->exists();

        $hasFirstReview = ! $hasCompletedService
            || Review::where('user_id', $user->id)->exists();

        $hasReferral = Bookmark::where('user_id', $user->id)->exists();

        return [$hasFirstService, $hasFirstReview, $hasReferral];
    }

    /**
     * Filter the ProfileCompletenessService projection down to the keys that matter for ONE Quick Start item, then
     * return: - done: true when no listed key is missing - href: the first missing key's focus_url (so the CTA scrolls
     * the user directly to the input that needs filling)
     *
     * @param  Projection  $projection
     * @param  array<int,string>  $keys
     * @return array{done:bool,href:string}
     */
    private function smartLink(array $projection, array $keys, string $fallback): array
    {
        $missing = array_values(array_filter(
            $projection['missing'] ?? [],
            static fn (array $m): bool => in_array($m['key'] ?? '', $keys, true),
        ));

        if ($missing === []) {
            return ['done' => true, 'href' => $fallback];
        }

        // Required missing fields jump ahead of recommended ones.
        usort($missing, static fn (array $a, array $b): int => (
            (($a['severity'] ?? 'recommended') === 'required' ? 0 : 1)
            <=> (($b['severity'] ?? 'recommended') === 'required' ? 0 : 1)
        ));

        return [
            'done' => false,
            'href' => Typed::string($missing[0]['focus_url'] ?? $fallback),
        ];
    }
}
