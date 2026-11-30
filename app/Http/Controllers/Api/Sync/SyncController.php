<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Sync;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\AppCustomerResource;
use App\Http\Resources\Api\AppEstimateResource;
use App\Http\Resources\Api\AppInvoiceResource;
use App\Http\Resources\Api\AppJobResource;
use App\Models\AppCustomer;
use App\Models\AppEstimate;
use App\Models\AppInvoice;
use App\Models\AppJob;
use App\Models\AppMileageLog;
use App\Models\AppReceipt;
use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * One round trip with everything that changed since the app's cursor, on a cold start or a reconnect; writes go to each
 * resource's own endpoint. Receipts and mileage come too, so they survive a reinstall or a new phone.
 */
final class SyncController extends Controller
{
    private const int PAGE = 500;

    public function all(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        $since = $request->integer('since');
        // The photos are loaded, or a job reads as having none and the next pull wipes them off the phone.
        $customers = $this->page(AppCustomer::withTrashed(), $user, $since);
        $jobs = $this->page(AppJob::withTrashed()->with('photos'), $user, $since);
        $estimates = $this->page(AppEstimate::withTrashed(), $user, $since);
        $invoices = $this->page(AppInvoice::withTrashed(), $user, $since);
        $receipts = $this->page(AppReceipt::withTrashed()->with('photos'), $user, $since);
        $mileage = $this->page(AppMileageLog::withTrashed(), $user, $since);
        $availability = $this->availability($user, $since);
        $cursor = $this->cursor([$customers, $jobs, $estimates, $invoices, $receipts, $mileage], $since, $availability);

        return response()->json([
            'data' => [
                'customers' => AppCustomerResource::collection($customers), 'jobs' => AppJobResource::collection($jobs),
                'estimates' => AppEstimateResource::collection($estimates), 'invoices' => AppInvoiceResource::collection($invoices),
                'receipts' => $receipts->map(fn (AppReceipt $receipt): array => [
                    'client_id' => $receipt->client_id, 'job_client_id' => $receipt->job_client_id, 'vendor' => $receipt->vendor, 'total_cents' => $receipt->total_cents,
                    'items' => $receipt->items, 'category' => $receipt->category, 'notes' => $receipt->notes, 'captured_at' => $receipt->captured_at?->toIso8601String(),
                    'photo_url' => $this->photoUrl($receipt), 'updated_at_ms' => (int) $receipt->updated_at_ms, 'deleted_at' => $receipt->deleted_at?->toIso8601String(),
                ])->values(),
                'mileage' => $mileage->map(static fn (AppMileageLog $trip): array => [
                    'client_id' => $trip->client_id, 'job_client_id' => $trip->job_client_id, 'miles' => $trip->miles, 'started_at' => $trip->started_at?->toIso8601String(),
                    'ended_at' => $trip->ended_at?->toIso8601String(), 'notes' => $trip->notes, 'purpose' => $trip->purpose,
                    'updated_at_ms' => (int) $trip->updated_at_ms, 'deleted_at' => $trip->deleted_at?->toIso8601String(),
                ])->values(),
                'availability' => $availability,
            ],
            // The app refetches /api/app/capabilities when capabilities_version moves.
            'meta' => ['next_since' => $cursor['next'], 'capabilities_version' => (int) $user->capabilities_version, 'has_more' => $cursor['more']],
        ]);
    }

    /**
     * One page of the account's rows changed after the cursor.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Collection<int, TModel>
     */
    private function page(Builder $query, User $user, int $since): Collection
    {
        $query->getQuery()->where('user_id', $user->id)->where('updated_at_ms', '>', $since)->orderBy('updated_at_ms')->limit(self::PAGE);

        return $query->get();
    }

    /**
     * A full page means more rows wait behind it: the cursor goes only as far as the smallest full page reached, or past
     * them all when none is full, and then past an availability change too, or that change would come back on every pull.
     *
     * @param  list<Collection<int, covariant Model>>  $pages
     * @param  array<string, mixed>|null  $availability
     * @return array{next: int, more: bool}
     */
    private function cursor(array $pages, int $since, ?array $availability): array
    {
        $latest = static fn (Collection $page): int => max([$since, ...array_map(static fn (Model $row): int => is_numeric($ms = $row->getAttribute('updated_at_ms')) ? (int) $ms : 0, $page->all())]);
        $full = array_values(array_filter($pages, static fn (Collection $page): bool => $page->count() === self::PAGE));
        if ($full !== []) {
            return ['next' => min(array_map($latest, $full)), 'more' => true];
        }

        $next = max([$since, ...array_map($latest, $pages)]);
        $changed = $availability['updated_at_ms'] ?? null;

        return ['next' => is_int($changed) ? max($next, $changed) : $next, 'more' => false];
    }

    private function photoUrl(AppReceipt $receipt): ?string
    {
        $photo = $receipt->photos->last();

        return $photo !== null ? Storage::disk($photo->disk)->url($photo->path) : null;
    }

    /**
     * The pro's weekly availability, only when it changed after the cursor: the same arrays the editor saves back, and
     * updated_at_ms for last-write-wins on the phone.
     *
     * @return array<string, mixed>|null
     */
    private function availability(User $user, int $since): ?array
    {
        $company = $user->companies()->first();
        $row = $company instanceof Company ? ProviderAvailability::query()->where('company_id', $company->id)->whereNull('date')->first() : null;
        $ms = $row?->updated_at?->valueOf() ?? 0;
        if (! $row instanceof ProviderAvailability || $ms <= $since) {
            return null;
        }

        return [
            'remote_id' => (string) $row->id, 'work_days' => $row->work_days ?? [1, 2, 3, 4, 5], 'slots' => $row->slots ?? [], 'vacation_days' => $row->vacation_days ?? [],
            'busy_slots' => $row->busy_slots ?? [], 'is_active' => (bool) ($row->is_active ?? true), 'updated_at_ms' => (int) $ms,
        ];
    }
}
