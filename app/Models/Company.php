<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasAddresses;
use App\Models\Concerns\HasCampaigns;
use App\Models\Concerns\HasDeals;
use App\Models\Concerns\HasLeads;
use App\Models\Concerns\HasMedia;
use App\Models\Concerns\HasPayments;
use App\Models\Concerns\HasQuotes;
use App\Models\Concerns\InteractsWithMeta;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

class Company extends AbstractModel
{
    use HasAddresses;
    use HasCampaigns;
    use HasDeals;
    use HasLeads;
    use HasMedia;
    use HasPayments;
    use HasQuotes;
    use InteractsWithMeta;
    use SoftDeletes;

    protected $fillable = [
        'owner_id', 'name', 'logo_url', 'service_area',
        'zipcode', 'service_radius_km',
        'funds', 'sales', 'revenue', 'withdrawals', 'is_active',
        'address_id', 'hourly_rate', 'is_admin', 'latitude', 'longitude', 'timezone', 'region_code',
        'min_lead_minutes',
        // The column was added with the gamification tables but never listed here, so the web contractor sign-up, which
        // sets it on the company it creates, threw MassAssignmentException on every attempt.
        'primary_specialty',
    ];

    protected $with = ['specialtySubtypes.specialty'];

    // Serialised as specialty_subtypes, the name the pages read, since relations go out in snake case.

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Where a customer's reply to an email sent for this business goes: its
     * business email, or else the owner's, never the platform's sending address.
     */
    public function replyToAddress(): ?string
    {
        $email = $this->business_email;
        if (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            return $email;
        }

        return $this->owner?->hasDeliverableEmail() === true ? $this->owner->email : null;
    }

    /**
     * The number a stranger may see on a public page: the one the pro chose to
     * publish, their business phone, or their Hometown line. Never the phone on
     * their account.
     */
    public function publicPhone(): ?string
    {
        return Typed::filled($this->getMeta('public_phone')) ?? Typed::filled($this->business_phone)
            ?? Typed::filled(AppPhoneSetting::query()->where('user_id', $this->owner_id)->where('status', 'active')->value('telnyx_number'));
    }

    /** The number that reaches the pro, for a customer with a job booked: the public one, else the phone on their account. */
    public function phoneForItsCustomers(): ?string
    {
        return $this->publicPhone() ?? Typed::filled($this->owner?->phone);
    }

    /** @return BelongsTo<Address, $this> */
    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'address_id');
    }

    /** @return HasMany<Listing, $this> */
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    /** @return BelongsToMany<SpecialtySubtype, $this> */
    public function specialtySubtypes(): BelongsToMany
    {
        return $this->belongsToMany(SpecialtySubtype::class, 'company_specialty_subtype');
    }

    /** @return HasMany<ContractorSpecialty, $this> */
    public function contractorSpecialties(): HasMany
    {
        return $this->hasMany(ContractorSpecialty::class);
    }

    /** @return HasMany<Customer, $this> */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    /** @return HasMany<CrmTask, $this> */
    public function crmTasks(): HasMany
    {
        return $this->hasMany(CrmTask::class);
    }

    /** @return HasMany<ActivityEntry, $this> */
    public function activityEntries(): HasMany
    {
        return $this->hasMany(ActivityEntry::class);
    }

    /** @return HasMany<CustomField, $this> */
    public function customFields(): HasMany
    {
        return $this->hasMany(CustomField::class);
    }

    /** @return HasOne<StripeAccount, $this> */
    public function stripeAccount(): HasOne
    {
        return $this->hasOne(StripeAccount::class);
    }

    /** @return HasMany<TeamMember, $this> */
    public function teamMembers(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    /** The company's time zone: its own, else its region's, else the one Hometown started in. */
    public function tz(): string
    {
        if (is_string($this->timezone) && $this->timezone !== '') {
            return $this->timezone;
        }

        $region = is_string($this->region_code) ? PricingRegion::query()->where('code', $this->region_code)->value('default_timezone') : null;

        return is_string($region) && $region !== '' ? $region : Timezone::BUSINESS;
    }

    /** The time zone of a company by id, the business default for none. */
    public static function tzOf(?int $companyId): string
    {
        $company = $companyId === null ? null : self::query()->find($companyId);

        return $company instanceof self ? $company->tz() : Timezone::BUSINESS;
    }

    /** The team can hand a job to it: the admin company, or one whose owner is an active, verified contractor. */
    public function isDispatchable(): bool
    {
        $owner = $this->owner;

        return $this->is_admin === true || ($owner instanceof User && $owner->is_contractor === true
            && $owner->contractor_verification_status === User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED
            && $owner->contractor_account_status === User::CONTRACTOR_ACCOUNT_STATUS_ACTIVE);
    }

    /**
     * The pros customers can find and book: an active business with its own name and a service area, owned by a
     * verified pro in good standing. - The owner's email is confirmed. More in docs/internal/audit/Company.md.
     */
    /** Companies the marketplace may show and book: never a developer's sandbox company.
     * @param Builder<static> $query
     * @return Builder<static> */
    #[Scope]
    protected function marketVisible(Builder $query): Builder
    {
        return $query->where('is_sandbox', false);
    }

    /** @param  Builder<static>  $query */
    #[Scope]
    protected function dispatchable(Builder $query): void
    {
        $query->where('is_active', true)->where(static fn (Builder $either): \Illuminate\Contracts\Database\Query\Builder => $either->where('is_admin', true)
            ->orWhereHas('owner', static fn (Builder $owner): \Illuminate\Contracts\Database\Query\Builder => $owner->where('is_contractor', true)->where('is_active', true)
                ->where('contractor_account_status', User::CONTRACTOR_ACCOUNT_STATUS_ACTIVE)
                ->where('contractor_verification_status', User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED)));
    }

    /** @param  Builder<static>  $query */
    #[Scope]
    protected function bookable(Builder $query): void
    {
        $query->where('is_active', true)
            ->where('is_admin', false)
            ->whereNotNull('service_area')
            ->where('service_area', '!=', '')
            ->whereNotNull('name')
            ->where('name', '!=', '')
            ->where('name', 'not like', "%'s Company")
            ->where('name', '!=', 'New Company')
            ->whereHas('owner', fn (Builder $owner): \Illuminate\Contracts\Database\Query\Builder => $owner
                ->where('is_contractor', true)
                ->where('is_active', true)
                ->whereNotNull('email_verified_at')
                ->where('contractor_account_status', 'active')
                ->where('contractor_verification_status', 'verified'));
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_admin' => 'boolean',
            'funds' => 'decimal:2',
            'sales' => 'decimal:2',
            'revenue' => 'decimal:2',
            'withdrawals' => 'decimal:2',
            'service_radius_km' => 'decimal:1',
            'min_lead_minutes' => 'integer',
        ];
    }
}
