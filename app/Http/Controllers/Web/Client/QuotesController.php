<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Client;

use App\Actions\Crm\ApproveQuoteAction;
use App\Actions\Crm\DeclineQuoteAction;
use App\Enums\QuoteStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityEntry;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

final class QuotesController extends Controller
{
    public function index(Request $request): JsonResponse|\Illuminate\View\View
    {
        $userId = (int) $request->user()?->id;

        $quotes = Quote::whereHas('customer', fn (Builder $q): Builder => $q->where('user_id', $userId))
            ->where('status', '!=', QuoteStatus::Draft->value)
            ->with(['customer', 'items', 'company:id,name,logo_url,brand_color'])
            ->orderByDesc('created_at')
            ->get();

        $summary = [
            'total_count' => $quotes->count(),
            'pending_count' => $quotes->filter(fn (Quote $q): bool => $q->customerState() === 'open')->count(),
            'approved_count' => $quotes->where('status', 'approved')->count(),
            'total_value' => Typed::float($quotes->sum('total_cents')) / 100,
        ];

        $mapped = $quotes->map(fn (Quote $q): array => $this->mapQuote($q))->values()->all();

        if ($request->wantsJson()) {
            return response()->json(['quotes' => $mapped, 'summary' => $summary]);
        }

        return view('web.portal.client.v2.quotes', [
            'quotes' => $mapped,
            'summary' => $summary,
        ]);
    }

    public function show(Request $request, int $id): Factory|View
    {
        $userId = (int) $request->user()?->id;

        $quote = Quote::whereHas('customer', fn (Builder $q): Builder => $q->where('user_id', $userId))
            ->where('status', '!=', QuoteStatus::Draft->value)
            ->with([
                'customer',
                'items',
                'signature',
                'company:id,name,logo_url,brand_color,business_email,business_phone',
                'activities' => fn (Builder $q): Builder => $q->latest('occurred_at')->limit(20),
            ])
            ->findOrFail($id);

        return view('web.portal.client.v2.quote-detail', [
            'quote' => $this->mapQuote($quote, detailed: true),
        ]);
    }

    public function approve(int $id): JsonResponse
    {
        $quote = $this->actableQuote($id);

        resolve(ApproveQuoteAction::class)->execute($quote, [], request()->ip(), request()->userAgent());

        return response()->json(['status' => 'approved']);
    }

    public function decline(Request $request, int $id): JsonResponse
    {
        Validator::validate($request->all(), ['reason' => ['nullable', 'string', 'max:1000']]);
        $quote = $this->actableQuote($id);

        resolve(DeclineQuoteAction::class)->execute($quote, Typed::stringOrNull($request->input('reason')));

        return response()->json(['status' => 'declined']);
    }

    private function actableQuote(int $id): Quote
    {
        $userId = (int) Auth::id();

        // ApproveQuoteAction and DeclineQuoteAction refuse an answered or expired quote with a message the page shows.
        return Quote::whereHas('customer', fn (Builder $q): Builder => $q->where('user_id', $userId))
            ->where('status', '!=', QuoteStatus::Draft->value)
            ->with(['customer'])
            ->findOrFail($id);
    }

    /** @return array<string, mixed> */
    private function mapQuote(Quote $quote, bool $detailed = false): array
    {
        $data = [
            'id' => $quote->id,
            'number' => $quote->number,
            'status' => $quote->status->value,
            'status_label' => $quote->status->label(),
            'status_color' => $quote->status->color(),
            'customer_state' => $quote->customerState(),
            'currency' => $quote->currency ?? 'USD',
            'subtotal_cents' => $quote->subtotal_cents,
            'discount_cents' => $quote->discount_cents,
            'tax_cents' => $quote->tax_cents,
            'total_cents' => $quote->total_cents,
            'deposit_cents' => $quote->deposit_cents,
            'valid_until' => $quote->valid_until?->toDateString(),
            'terms' => $quote->terms,
            'sent_at' => $quote->sent_at?->toIso8601String(),
            'approved_at' => $quote->approved_at?->toIso8601String(),
            'declined_at' => $quote->declined_at?->toIso8601String(),
            'created_at' => $quote->created_at?->toIso8601String(),
            'company' => $quote->company !== null ? [
                'id' => $quote->company->id,
                'name' => $quote->company->name,
                'logo_url' => $quote->company->logo_url,
                'brand_color' => $quote->company->brand_color,
            ] : null,
            'items' => $quote->items->map(fn (QuoteItem $i): array => [
                'id' => $i->id,
                'description' => $i->description,
                'quantity' => (float) $i->quantity,
                'unit_price_cents' => $i->unit_price_cents,
                'line_total_cents' => $i->line_total_cents,
                'taxable' => $i->taxable,
            ])->all(),
        ];

        return $this->withTheDetail($detailed, $data, $quote);
    }

    /**
     * What the quote's own page adds: the business's contacts, the signature and the history.
     *
     * @param  array{id: int<0, max>, number: string, status: 'approved'|'converted'|'declined'|'draft'|'expired'|'sent'|'viewed', status_label: string, status_color: string, customer_state: string, currency: string, subtotal_cents: int, discount_cents: int, tax_cents: int, total_cents: int, deposit_cents: int, valid_until: string|null, terms: string|null, sent_at: string|null, approved_at: string|null, declined_at: string|null, created_at: string|null, company: array{id: int<0, max>, name: string|null, logo_url: string|null, brand_color: string|null}|null, items: array<int, array{id: int<0, max>, description: string, quantity: float, unit_price_cents: int, line_total_cents: int, taxable: bool}>}  $data
     * @return array{id: int<0, max>, number: string, status: 'approved'|'converted'|'declined'|'draft'|'expired'|'sent'|'viewed', status_label: string, status_color: string, customer_state: string, currency: string, subtotal_cents: int, discount_cents: int, tax_cents: int, total_cents: int, deposit_cents: int, valid_until: string|null, terms: string|null, sent_at: string|null, approved_at: string|null, declined_at: string|null, created_at: string|null, company: array{id: int<0, max>, name: string|null, logo_url: string|null, brand_color: string|null}|null, items: array<int, array{id: int<0, max>, description: string, quantity: float, unit_price_cents: int, line_total_cents: int, taxable: bool}>}|array{id: int<0, max>, number: string, status: 'approved'|'converted'|'declined'|'draft'|'expired'|'sent'|'viewed', status_label: string, status_color: string, customer_state: string, currency: string, subtotal_cents: int, discount_cents: int, tax_cents: int, total_cents: int, deposit_cents: int, valid_until: string|null, terms: string|null, sent_at: string|null, approved_at: string|null, declined_at: string|null, created_at: string|null, company: array{business_email: string|null, business_phone: string|null}|array{id: int<0, max>, name: string|null, logo_url: string|null, brand_color: string|null, business_email: string|null, business_phone: string|null}, items: array<int, array{id: int<0, max>, description: string, quantity: float, unit_price_cents: int, line_total_cents: int, taxable: bool}>, signature: array{id: int<0, max>, signed_at: string|null}|null, activities: array<int, array{id: int<0, max>, kind: string, summary: string|null, actor_type: 'ai'|'customer'|'system'|'user', occurred_at: string}>}
     */
    private function withTheDetail(bool $detailed, array $data, Quote $quote): array
    {
        if ($detailed) {
            $data['company']['business_email'] = $quote->company->business_email ?? null;
            $data['company']['business_phone'] = $quote->company?->phoneForItsCustomers();
            $data['signature'] = $quote->signature !== null ? [
                'id' => $quote->signature->id,
                'signed_at' => $quote->signature->created_at?->toIso8601String(),
            ] : null;
            $data['activities'] = $quote->activities->map(fn (ActivityEntry $a): array => [
                'id' => $a->id,
                'kind' => $a->kind,
                'summary' => $a->summary,
                'actor_type' => $a->actor_type->value ?? 'system',
                'occurred_at' => $a->occurred_at?->toIso8601String(),
            ])->all();
        }

        return $data;
    }
}
