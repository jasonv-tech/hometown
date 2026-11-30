<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Client;

use App\Http\Controllers\Controller;
use App\Models\ActivityEntry;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Quote;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ActivityController extends Controller
{
    /**
     * What a customer may read about themselves: their quotes and their
     * payments. The same log holds the pro's notes, pipeline stages, deals and
     * tasks about that customer, which stay with the pro.
     */
    private const array QUOTE_EVENTS = ['quote.sent', 'quote.approved', 'quote.declined', 'quote.converted_to_appointment'];

    private const array PAYMENT_EVENTS = ['payment.received', 'payment.manual_recorded', 'payment.marked_paid', 'payment.refunded'];

    public function index(Request $request): JsonResponse|View
    {
        $userId = (int) $request->user()?->id;
        $query = $this->activityOf($userId, $request);

        $activities = $query->paginate(50)->withQueryString();

        $mapped = collect($activities->items())->map(fn (ActivityEntry $a): array => [
            'id' => $a->id,
            'kind' => $a->kind,
            'summary' => $this->forTheCustomer($a),
            'occurred_at' => $a->occurred_at?->toIso8601String(),
        ])->all();

        if ($request->wantsJson()) {
            return response()->json([
                'activities' => $mapped,
                'pagination' => [
                    'current_page' => $activities->currentPage(),
                    'last_page' => $activities->lastPage(),
                    'total' => $activities->total(),
                ],
            ]);
        }

        return view('web.portal.client.v2.activity', [
            'activities' => $mapped,
            'pagination' => [
                'current_page' => $activities->currentPage(),
                'last_page' => $activities->lastPage(),
                'total' => $activities->total(),
            ],
        ]);
    }

    /**
     * The quote and payment events of the client's accounts, by kind when one is asked for.
     *
     * @param  int<0, max>  $userId
     * @return \Illuminate\Database\Eloquent\Builder<ActivityEntry>
     */
    private function activityOf(int $userId, Request $request): \Illuminate\Database\Eloquent\Builder
    {
        $customerIds = Customer::where('user_id', $userId)->pluck('id');
        $quoteIds = Quote::whereIn('customer_id', $customerIds)->pluck('id');
        $paymentIds = Payment::whereIn('customer_id', $customerIds)->pluck('id');

        $query = ActivityEntry::where(function (Builder $scope) use ($quoteIds, $paymentIds): void {
            $scope->where(fn (\Illuminate\Contracts\Database\Query\Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->whereIn('subject_type', [(new Quote)->getMorphClass(), Quote::class])
                ->whereIn('subject_id', $quoteIds)
                ->whereIn('kind', self::QUOTE_EVENTS))
                ->orWhere(fn (\Illuminate\Contracts\Database\Query\Builder $q): \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder => $q->whereIn('subject_type', [(new Payment)->getMorphClass(), Payment::class])
                    ->whereIn('subject_id', $paymentIds)
                    ->whereIn('kind', self::PAYMENT_EVENTS));
        })->with(['subject', 'company:id,name'])->orderByDesc('occurred_at')->orderByDesc('id');

        // The page's Quotes and Payments tabs, inside the scope above.
        $group = $request->query('kind');
        if (in_array($group, ['quote', 'payment'], true)) {
            $query->where('kind', 'like', "{$group}.%");
        }

        return $query;
    }

    /** The event in the customer's words; the log's summary is written for the pro. */
    private function forTheCustomer(ActivityEntry $entry): string
    {
        $pro = $entry->company->name ?? 'Your pro';
        $subject = $entry->subject;
        $quote = $subject instanceof Quote && filled($subject->number) ? "quote {$subject->number}" : 'a quote';
        $amount = $subject instanceof Payment ? '$'.number_format(abs((int) $subject->amount_cents) / 100, 2) : null;

        return match ($entry->kind) {
            'quote.sent' => "{$pro} sent you {$quote}",
            'quote.approved' => "You approved {$quote} from {$pro}",
            'quote.declined' => "You declined {$quote} from {$pro}",
            'quote.converted_to_appointment' => "{$pro} booked the work on {$quote}",
            'payment.received' => "You paid {$pro} {$amount}",
            'payment.manual_recorded', 'payment.marked_paid' => "{$pro} recorded your {$amount} payment",
            'payment.refunded' => "{$pro} issued a refund on your {$amount} payment",
            default => $entry->summary ?? '',
        };
    }
}
