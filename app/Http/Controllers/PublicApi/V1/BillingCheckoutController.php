<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1;

use App\Actions\Billing\StartCheckoutAction;
use App\Exceptions\PublicApi\Problem;
use App\Http\Controllers\Controller;
use App\Http\Controllers\PublicApi\V1\Concerns\StrictParams;
use App\Models\Platform\ApiCaller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Validator;

/** POST /v1/billing/checkout: a Checkout page to buy a pack, the Business plan or the Records add-on. Live keys only. */
final class BillingCheckoutController extends Controller
{
    use StrictParams;

    public function __construct(private readonly StartCheckoutAction $checkout) {}

    public function __invoke(Request $request): JsonResponse
    {
        if (! $this->apiKey()->isLive()) {
            throw Problem::make('test_key_on_live_route', 'Buying credits needs a live key. Test keys work with every other operation.');
        }

        $this->onlyParams($request, ['pack', 'success_url', 'cancel_url'], 'body');
        Validator::make($request->all(), [
            'pack' => ['required', 'string', 'max:40'],
            'success_url' => ['required', 'url:https', 'max:2000'],
            'cancel_url' => ['required', 'url:https', 'max:2000'],
        ])->validate();

        $pack = $request->string('pack')->toString();
        $tenant = ApiCaller::tenant();
        $session = $this->checkout->execute($tenant, $pack, $request->string('success_url')->toString(), $request->string('cancel_url')->toString());

        return new JsonResponse([
            'id' => $session['id'],
            'object' => 'checkout_session',
            'pack' => $pack,
            'amount_cents' => $session['amount_total'],
            'currency' => $session['currency'],
            'url' => $session['url'],
            'expires_at' => Date::createFromTimestampUTC($session['expires_at'])->toIso8601String(),
        ], 201);
    }
}
