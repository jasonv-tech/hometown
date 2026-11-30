<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Developer;

use App\Actions\Developers\ReadProgramOpeningAction;
use App\Actions\Developers\RegisterDeveloperAction;
use App\Actions\Platform\AcceptLegalTermsAction;
use App\Enums\Platform\ApiKeyEnvironment;
use App\Enums\Platform\ApiTenantStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Developer\Concerns\ServesTheTenantOwner;
use App\Models\Developers\DeveloperAccount;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use App\Models\Platform\BillingCustomer;
use App\Models\PricingRegion;
use App\Models\User;
use App\Services\Platform\ApiKeyService;
use App\Services\Platform\PublicOpening;
use App\Support\LegalTerms;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Opening an API account from the portal: the account, its billing customer and a test key in one step.
 * A live key waits for what ApiTenant::liveKeySteps asks. Closed until platform.self_signup is on or the API opens.
 */
final class SignupController extends Controller
{
    use ServesTheTenantOwner;

    public function __construct(
        private readonly ApiKeyService $keys,
        private readonly PublicOpening $opening,
        private readonly AcceptLegalTermsAction $acceptTerms,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        abort_unless($this->opening->selfSignup(), 404);
        if ($this->tenant() instanceof ApiTenant) {
            return redirect('/portal/developer');
        }

        return $this->page('developer-signup', 'Open an API account', [
            'regions' => $this->regions($request->user()?->country),
            'email' => $request->user()?->email,
            'legal' => ['version' => LegalTerms::current(), 'links' => LegalTerms::links()],
            // The open edition's link opens accounts as community; anything else is a portal account.
            'origin' => $request->query('origin') === 'community' ? 'community' : 'portal',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($this->opening->selfSignup(), 404);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        if ($this->tenant() instanceof ApiTenant) {
            throw ValidationException::withMessages(['name' => __('developer.signup_exists')]);
        }

        Validator::validate($request->all(), [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'region' => ['required', 'string', 'max:16'],
            'locale' => ['required', 'in:en-US,en-GB,es-MX,es-ES'],
            'billing_email' => ['required', 'email:strict', 'max:191'],
            'legal_name' => ['nullable', 'string', 'max:160'],
            'tax_id' => ['nullable', 'string', 'max:40'],
            'accept_terms' => ['accepted'],
        ], ['accept_terms.accepted' => __('developer.signup_terms')]);
        $region = PricingRegion::query()->where('code', $request->string('region')->toString())->where('status', 'active')->first()
            ?? throw ValidationException::withMessages(['region' => __('developer.signup_region')]);

        // A developer account is for invited developers until the program opens.
        if ($request->input('account_type') === 'developer' && ! $this->invitedOrOpen($user)) {
            throw ValidationException::withMessages(['name' => 'The developer program is open to invited developers for now.']);
        }

        [$tenant, $secret] = DB::transaction(fn (): array => $this->open($user, $region, $request));
        if ($request->input('account_type') === 'developer') {
            resolve(RegisterDeveloperAction::class)->execute($user, $tenant);
        }

        return response()->json(['tenant' => $tenant->public_id, 'secret' => $secret, 'redirect' => '/portal/developer'], 201, ['Cache-Control' => 'no-store']);
    }

    /** @return array{0: ApiTenant, 1: string} */
    private function open(User $user, PricingRegion $region, Request $request): array
    {
        $name = $request->string('name')->toString();
        $slug = Str::slug($name);
        $slug = $slug === '' ? 'account' : $slug;

        $tax = array_filter(['legal_name' => $request->string('legal_name')->toString(), 'tax_id' => $request->string('tax_id')->toString()], static fn (string $value): bool => $value !== '');
        $tenant = ApiTenant::query()->create([
            'owner_user_id' => $user->id, 'name' => $name, 'origin' => $request->input('origin') === 'community' ? 'community' : 'portal', 'status' => ApiTenantStatus::Active,
            'slug' => ApiTenant::query()->where('slug', $slug)->exists() ? $slug.'-'.Str::lower(Str::random(4)) : $slug,
            'country_code' => $region->country_code, 'currency' => $region->currency, 'locale' => $request->string('locale')->toString(),
            'timezone' => $region->default_timezone, 'region_code' => $region->code, 'billing_email' => $request->string('billing_email')->toString(),
            'rate_limit_per_minute' => config()->integer('platform.limits.rate_limit_per_minute'),
            'daily_request_cap' => config()->integer('platform.limits.daily_request_cap'),
            'settings' => ['tax' => $tax],
        ]);
        BillingCustomer::forTenant($tenant);
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'created', 'actor_user_id' => $user->id, 'ip' => $request->ip(), 'details' => ['via' => 'portal']]);
        ($this->acceptTerms)($tenant, $user->id, $request->ip());
        [, $secret] = $this->keys->issue($tenant, ApiKeyEnvironment::Test, 'First test key', $tenant->grantableScopes(), null, $user->id, ip: $request->ip());

        return [$tenant, $secret];
    }

    /**
     * The regions an account can open in: the owner's country first, then the home market, then by name.
     *
     * @return list<array<string, mixed>>
     */
    private function regions(mixed $country): array
    {
        $home = config()->string('platform.home_region');
        $country = $this->countryCode($country);

        return array_values(PricingRegion::query()->where('status', 'active')->orderBy('name')->get()
            ->sortBy(static fn (PricingRegion $r): int => match (true) {
                $country !== null && $r->country_code === $country => 0,
                $r->code === $home => 1,
                default => 2,
            })
            ->map(static fn (PricingRegion $r): array => $r->only(['code', 'name', 'country_code', 'currency', 'default_locale']))
            ->all());
    }

    /** The profile's country as the two letters a region carries: profiles hold "USA", "Mexico" or "MX" alike. */
    private function countryCode(mixed $country): ?string
    {
        $key = is_string($country) ? mb_strtolower(trim($country)) : '';

        return match ($key) {
            'us', 'usa', 'united states', 'united states of america' => 'US',
            'mx', 'mex', 'mexico', 'méxico' => 'MX',
            'es', 'esp', 'spain', 'españa' => 'ES',
            'gb', 'gbr', 'uk', 'united kingdom' => 'GB',
            default => null,
        };
    }

    private function invitedOrOpen(User $user): bool
    {
        return DeveloperAccount::query()->where('contact_email', $user->email)->whereNull('api_tenant_id')->exists() || resolve(ReadProgramOpeningAction::class)->execute();
    }
}
