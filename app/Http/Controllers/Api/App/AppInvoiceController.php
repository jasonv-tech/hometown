<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Events\Invoices\InvoicePaid;
use App\Http\Controllers\Api\Sync\Concerns\ServesAnOfflineList;
use App\Http\Controllers\Controller;
use App\Models\AppInvoice;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sync endpoints for mobile invoices (/api/invoices). Delta pull via ?since,
 * client_id-bound writes, last-write-wins. PDF generation is deferred; pdf_url
 * is null until a later phase wires the renderer.
 */
class AppInvoiceController extends Controller
{
    use ServesAnOfflineList;

    public function index(Request $request): JsonResponse
    {
        return $this->changesSince($request, AppInvoice::withTrashed(), fn (Collection $rows): array => $rows->map(fn (AppInvoice $i): array => $this->resource($i))->all());
    }

    public function store(Request $request): JsonResponse
    {
        return $this->withIdempotency($request, 'invoice.create', function () use ($request): JsonResponse {
            $data = $this->validateData($request);
            $invoice = AppInvoice::query()->firstOrNew(['user_id' => $this->actor($request)->id, 'client_id' => $data['client_id'] ?? null]);
            $this->save($invoice, $data + ['user_id' => $this->actor($request)->id]);

            return response()->json(['data' => $this->resource($invoice)], 201);
        });
    }

    public function update(Request $request, string $clientId): JsonResponse
    {
        $invoice = AppInvoice::where('user_id', $this->actor($request)->id)
            ->where('client_id', $clientId)
            ->first();
        $data = $this->validateData($request);

        if (($invoice === null)) {
            $this->save($invoice = new AppInvoice, $data + ['user_id' => $this->actor($request)->id, 'client_id' => $clientId]);

            return response()->json(['data' => $this->resource($invoice)], 201);
        }

        if ($invoice->updated_at_ms > ($data['updated_at_ms'] ?? 0)) {
            return response()->json(['data' => $this->resource($invoice)], 409);
        }

        $this->save($invoice, $data);

        return response()->json(['data' => $this->resource($invoice)]);
    }

    /**
     * Saves the invoice; the first time it is paid, however it arrives (made offline already paid, or marked paid
     * later), stamps the day and opens a referral's commission.
     *
     * @param  array<string, mixed>  $data
     */
    private function save(AppInvoice $invoice, array $data): void
    {
        $nowPaid = ($data['status'] ?? null) === 'paid' && $invoice->paid_at === null;
        if ($nowPaid) {
            $data['paid_at'] = now();
        }

        $invoice->fill($data)->save();
        if ($nowPaid) {
            event(new InvoicePaid('app_invoice', $invoice->id, (int) $invoice->total_cents, 'USD'));
        }
    }

    public function send(Request $request, string $clientId): JsonResponse
    {
        $invoice = AppInvoice::where('user_id', $this->actor($request)->id)
            ->where('client_id', $clientId)
            ->first();
        if ($invoice !== null) {
            $invoice->update(['status' => 'sent', 'sent_at' => now()]);
        }

        return response()->json(['data' => ['client_id' => $clientId, 'sent' => true]]);
    }

    public function destroy(Request $request, string $clientId): JsonResponse
    {
        $invoice = AppInvoice::where('user_id', $this->actor($request)->id)
            ->where('client_id', $clientId)
            ->first();
        // Soft-delete so the deletion syncs back to other devices via the
        // delta's `deleted` flag (matches estimates/jobs).
        $invoice?->delete();

        return response()->json(['data' => ['client_id' => $clientId, 'deleted' => true]]);
    }

    /** @return array<string, mixed> the invoice's fields the app may write */
    private function validateData(Request $request): array
    {
        return $this->validInput($request, [
            ...self::BILLED_IDS,
            'status' => ['required', 'in:draft,sent,paid,overdue'],
            'total_cents' => ['required', 'numeric'],
            'items' => ['nullable'],
            'tax_rate' => ['nullable', 'numeric'],
            'discount_cents' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'string'],
            'due_at' => ['nullable', 'date'],
            'updated_at_ms' => ['required', 'integer'],
        ]);
    }

    /** @return array<string, mixed> */
    private function resource(AppInvoice $i): array
    {
        return [
            'client_id' => $i->client_id,
            'job_client_id' => $i->job_client_id,
            'customer_client_id' => $i->customer_client_id,
            'status' => $i->status,
            'total_cents' => $i->total_cents,
            'items' => $i->items,
            'tax_rate' => $i->tax_rate,
            'discount_cents' => $i->discount_cents,
            'notes' => $i->notes,
            'due_at' => $i->due_at?->toIso8601String(),
            'pdf_url' => $i->pdf_url,
            'sent_at' => $i->sent_at?->toIso8601String(),
            'paid_at' => $i->paid_at?->toIso8601String(),
            'updated_at_ms' => $i->updated_at_ms,
            'deleted' => $i->trashed(),
        ];
    }
}
