<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Models\Money\ReferralSettlement;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Collection;
use Inertia\Inertia;
use Inertia\Response;

/** The referral commissions across the network: what is due, paid, settled offline or void. */
final class ReferralsController extends Controller
{
    public function index(): Response
    {
        $rows = ReferralSettlement::query()->latest('id')->limit(200)->get();
        $names = User::query()->whereIn('id', $rows->pluck('payer_user_id')->merge($rows->pluck('payee_user_id'))->unique())->get(['id', 'first_name', 'last_name'])
            ->mapWithKeys(static fn (User $user): array => [$user->id => trim($user->first_name.' '.$user->last_name)]);

        return Inertia::render('referrals/index', [
            'settlements' => $rows->map(static fn (ReferralSettlement $s): array => [
                'id' => $s->id, 'payer' => $names[$s->payer_user_id] ?? '', 'payee' => $names[$s->payee_user_id] ?? '',
                'amount_cents' => $s->amount_cents, 'currency' => $s->currency, 'status' => $s->status, 'method' => $s->method,
                'due_at' => $s->due_at->toDateString(), 'settled_at' => $s->settled_at?->toDateString(),
            ])->values()->all(),
            'totals' => $rows->groupBy('status')->map(static fn (Collection $group): int => Typed::int($group->sum('amount_cents')))->all(),
        ]);
    }
}
