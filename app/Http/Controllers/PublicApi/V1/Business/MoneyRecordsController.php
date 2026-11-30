<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1\Business;

use App\Http\Controllers\PublicApi\V1\Business\Concerns\ServesTheBusiness;
use App\Models\AppEstimate;
use App\Models\AppInvoice;
use App\Models\AppMileageLog;
use App\Models\AppReceipt;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** The pro's estimates, invoices, receipts and mileage, read through the Business API; estimates can also be drafted. */
final class MoneyRecordsController
{
    use ServesTheBusiness;

    public function estimates(Request $request): JsonResponse
    {
        return $this->page($request, AppEstimate::query()->where('user_id', $this->subject()->userId), $this->estimate(...));
    }

    public function showEstimate(string $id): JsonResponse
    {
        return new JsonResponse($this->estimate($this->one(AppEstimate::query()->where('user_id', $this->subject()->userId), $id, 'estimate')));
    }

    public function storeEstimate(Request $request): JsonResponse
    {
        $data = ValidInput::of($request->all(), [
            'service_title' => ['required', 'string', 'max:255'], 'service_description' => ['nullable', 'string', 'max:5000'],
            'price_min_cents' => ['required', 'integer', 'min:0'], 'price_max_cents' => ['required', 'integer', 'gte:price_min_cents'],
        ]);
        $estimate = AppEstimate::query()->create([
            'user_id' => $this->subject()->userId, 'client_id' => (string) Str::uuid(), 'status' => 'draft',
            'service_title' => ($data['service_title'] ?? null), 'service_description' => $data['service_description'] ?? null,
            'price_min' => Typed::int($data['price_min_cents'] ?? null) / 100, 'price_max' => Typed::int($data['price_max_cents'] ?? null) / 100, 'updated_at_ms' => now()->getTimestampMs(),
        ]);

        return new JsonResponse($this->estimate($estimate), 201);
    }

    public function invoices(Request $request): JsonResponse
    {
        return $this->page($request, AppInvoice::query()->where('user_id', $this->subject()->userId), $this->invoice(...));
    }

    public function showInvoice(string $id): JsonResponse
    {
        return new JsonResponse($this->invoice($this->one(AppInvoice::query()->where('user_id', $this->subject()->userId), $id, 'invoice')));
    }

    public function receipts(Request $request): JsonResponse
    {
        return $this->page($request, AppReceipt::query()->where('user_id', $this->subject()->userId), fn (AppReceipt $receipt): array => [
            'id' => $receipt->publicId(), 'object' => 'receipt', 'vendor' => $receipt->vendor, 'total_cents' => (int) $receipt->total_cents,
            'category' => $receipt->category, 'captured_at' => $this->at($receipt->captured_at),
        ]);
    }

    public function mileage(Request $request): JsonResponse
    {
        return $this->page($request, AppMileageLog::query()->where('user_id', $this->subject()->userId), fn (AppMileageLog $log): array => [
            'id' => $log->publicId(), 'object' => 'mileage', 'miles' => (float) $log->miles, 'purpose' => $log->purpose,
            'started_at' => $this->at($log->started_at), 'ended_at' => $this->at($log->ended_at),
        ]);
    }

    /** @return array<string, mixed> */
    private function estimate(AppEstimate $estimate): array
    {
        return [
            'id' => $estimate->publicId(), 'object' => 'contractor_estimate', 'status' => $estimate->status, 'service_title' => $estimate->service_title,
            'price_min_cents' => $estimate->price_min === null ? null : (int) round((float) $estimate->price_min * 100),
            'price_max_cents' => $estimate->price_max === null ? null : (int) round((float) $estimate->price_max * 100),
            'sent_at' => $this->at($estimate->sent_at), 'created_at' => $this->at($estimate->created_at),
        ];
    }

    /** @return array<string, mixed> */
    private function invoice(AppInvoice $invoice): array
    {
        return [
            'id' => $invoice->publicId(), 'object' => 'invoice', 'status' => $invoice->status, 'total_cents' => (int) $invoice->total_cents,
            'discount_cents' => (int) $invoice->discount_cents, 'due_at' => $this->at($invoice->due_at), 'sent_at' => $this->at($invoice->sent_at),
            'paid_at' => $this->at($invoice->paid_at), 'created_at' => $this->at($invoice->created_at),
        ];
    }
}
