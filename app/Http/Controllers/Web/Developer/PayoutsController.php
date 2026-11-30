<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Developer;

use App\Support\Typed;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Developer\Concerns\ServesTheTenantOwner;
use App\Models\Developers\DeveloperAccount;
use App\Models\Money\DeveloperPayout;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Stripe\StripeClient;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** /portal/developer/payouts: the monthly statements, and the Stripe Express account the developer is paid to. */
final class PayoutsController extends Controller
{
    use ServesTheTenantOwner;

    public function show(): View
    {
        $developer = $this->developer();

        return $this->page('developer-payouts', 'Payouts', [
            'developer' => $developer instanceof DeveloperAccount,
            'connected' => $developer?->stripe_connect_account_id !== null,
            'share_bps' => $developer?->shareBps(),
            'payouts' => $developer instanceof DeveloperAccount ? DeveloperPayout::query()->where('developer_account_id', $developer->id)->latest('period_start')->limit(24)->get()
                ->map(static fn (DeveloperPayout $payout): array => [
                    'id' => $payout->id, 'month' => $payout->period_start->format('Y-m'), 'gross_cents' => $payout->gross_cents,
                    'amount_cents' => $payout->amount_cents, 'status' => $payout->status, 'statement' => $payout->statement_path !== null,
                ])->values()->all() : [],
        ]);
    }

    /** A Stripe Express account for the developer, made once, and the link to finish it. */
    public function connect(): JsonResponse
    {
        $developer = $this->developer();
        if (! $developer instanceof DeveloperAccount) {
            return response()->json(['message' => 'Only a developer account is paid out.'], 403);
        }

        $stripe = new StripeClient(Typed::string(config('stripe.platform_secret')));
        if ($developer->stripe_connect_account_id === null) {
            $account = $stripe->accounts->create(['type' => 'express', 'email' => $developer->contact_email, 'capabilities' => ['transfers' => ['requested' => true]], 'metadata' => ['developer_account_id' => (string) $developer->id]], ['idempotency_key' => 'developer-connect-'.$developer->id]);
            $developer->forceFill(['stripe_connect_account_id' => $account->id])->save();
        }

        $link = $stripe->accountLinks->create(['account' => (string) $developer->stripe_connect_account_id, 'refresh_url' => url('/portal/developer/payouts'), 'return_url' => url('/portal/developer/payouts?connected=1'), 'type' => 'account_onboarding']);

        return response()->json(['url' => $link->url]);
    }

    public function statement(int $payout): StreamedResponse
    {
        $developer = $this->developer();
        $row = DeveloperPayout::query()->where('developer_account_id', $developer?->id)->findOrFail($payout);
        abort_if($row->statement_path === null, 404);

        return Storage::download($row->statement_path, 'hometown-statement-'.$row->period_start->format('Y-m').'.pdf');
    }

    private function developer(): ?DeveloperAccount
    {
        return DeveloperAccount::query()->where('api_tenant_id', $this->tenantOrFail()->id)->first();
    }
}
