<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Developer;

use App\Actions\Billing\EnsureStripeCustomerAction;
use App\Actions\Billing\ReadPurchaseOptionsAction;
use App\Actions\Billing\SaveBillingProfileAction;
use App\Actions\Billing\StartCheckoutAction;
use App\Contracts\Billing\BillingGatewayContract;
use App\Domain\Billing\TaxIdRejected;
use App\Domain\Credits\PricingCatalog;
use App\Exceptions\PublicApi\Problem;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Developer\Concerns\ServesTheTenantOwner;
use App\Models\Platform\BillingCustomer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Buying from the dashboard: the billing profile the tax needs, the monthly cap and the automatic
 * top-up, and the Stripe pages for a pack, a plan, a card or the invoices. Credits arrive when the
 * invoice is paid, never when the page returns.
 */
final class BillingPurchaseController extends Controller
{
    use ServesTheTenantOwner;

    public function __construct(
        private readonly EnsureStripeCustomerAction $stripeCustomer,
        private readonly BillingGatewayContract $gateway,
        private readonly PricingCatalog $catalog,
        private readonly StartCheckoutAction $checkout,
        private readonly ReadPurchaseOptionsAction $options,
        private readonly SaveBillingProfileAction $saveProfile,
    ) {}

    public function profile(Request $request): JsonResponse
    {
        $tenant = $this->tenantOrFail();
        Validator::validate($request->all(), [
            'legal_name' => ['nullable', 'string', 'max:120'],
            'tax_id' => ['nullable', 'string', 'max:40'],
            'line1' => ['nullable', 'string', 'max:120'],
            'line2' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:80'],
            'region' => ['nullable', 'string', 'max:80'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'country' => ['required', 'string', 'size:2'],
            'monthly_cap' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'auto_topup_threshold' => ['nullable', 'integer', 'min:1', 'max:10000000', 'required_with:auto_topup_pack'],
            'auto_topup_pack' => ['nullable', 'string', Rule::in($this->catalog->packNames()), 'required_with:auto_topup_threshold'],
        ]);
        $text = static fn (string $field): ?string => $request->filled($field) ? trim($request->string($field)->toString()) : null;
        $whole = static fn (string $field): ?int => $request->filled($field) ? $request->integer($field) : null;
        $country = strtoupper($request->string('country')->toString());
        $address = array_filter([
            'line1' => $text('line1'), 'line2' => $text('line2'), 'city' => $text('city'),
            'region' => $text('region'), 'postal_code' => $text('postal_code'), 'country' => $country,
        ], static fn (?string $v): bool => $v !== null && $v !== '');

        try {
            $this->saveProfile->execute($tenant, [
                'legal_name' => $text('legal_name'), 'tax_id' => $text('tax_id'), 'address' => $address, 'country' => $country,
                'monthly_cap' => $whole('monthly_cap'), 'auto_topup_threshold' => $whole('auto_topup_threshold'), 'auto_topup_pack' => $text('auto_topup_pack'),
            ], $this->actorId(), $request->ip());
        } catch (TaxIdRejected) {
            throw ValidationException::withMessages(['tax_id' => "Stripe does not accept this tax id for {$country}. Check the number."]);
        }

        return response()->json($this->options->execute($tenant));
    }

    public function checkout(Request $request): JsonResponse
    {
        $tenant = $this->tenantOrFail();
        Validator::validate($request->all(), ['pack' => ['required', 'string', Rule::in($this->catalog->checkoutNames())]]);
        $back = route('portal.developer.billing');

        return $this->stripePage(fn (): string => $this->checkout->execute($tenant, $request->string('pack')->toString(), $back.'?checkout=done', $back.'?checkout=cancelled')['url']);
    }

    public function card(): JsonResponse
    {
        $customer = BillingCustomer::forTenant($this->tenantOrFail());
        $back = route('portal.developer.billing');

        return $this->stripePage(fn (): string => $this->gateway->setupCard($this->stripeCustomer->execute($customer), $customer->currency, $back.'?card=saved', $back)['url']);
    }

    public function invoices(): JsonResponse
    {
        $customer = BillingCustomer::forTenant($this->tenantOrFail());

        return $this->stripePage(fn (): string => $this->gateway->portalUrl($this->stripeCustomer->execute($customer), route('portal.developer.billing')));
    }

    /** @param callable(): string $open */
    private function stripePage(callable $open): JsonResponse
    {
        try {
            return response()->json(['url' => $open()]);
        } catch (Problem $problem) {
            return response()->json(['message' => $problem->getMessage(), 'code' => $problem->errorCode], $problem->status);
        } catch (Throwable $e) {
            Log::channel('billing')->error('Stripe page not opened', ['error' => $e->getMessage()]);

            return response()->json(['message' => __('developer.stripe_down')], 502);
        }
    }
}
