<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1\Estimating;

use App\Actions\Credits\ReserveCreditsAction;
use App\Actions\Platform\ChargeApiEstimateAction;
use App\Actions\Platform\PriceApiEstimateAction;
use App\Domain\Credits\MonthlyCapReached;
use App\Exceptions\PublicApi\Problem;
use App\Http\Controllers\PublicApi\V1\Concerns\StrictParams;
use App\Http\Resources\PublicApi\EstimateResource;
use App\Jobs\Platform\RunApiEstimateJob;
use App\Models\Platform\ApiEstimate;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantCustomer;
use App\Models\Platform\CreditHold;
use App\Models\PricingRegion;
use App\Services\Platform\ImageIngest;
use App\Services\Platform\ModerationGate;
use App\Services\Platform\PendingPhotos;
use App\Services\Platform\SandboxResponder;
use App\Support\Ai\AiContext;
use DateTimeInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /v1/estimates and its follow-ups. A live key holds the call's credits before the model is asked and pays only
 * for an answer; any 4xx or 5xx gives them back. In mode async the request answers 202 processing and RunApiEstimateJob
 * finishes it. A test key never pays, and answers "sandbox:" inputs without the model.
 */
final readonly class CreateEstimate
{
    use StrictParams;

    public function __construct(
        private EstimateInput $input,
        private PriceApiEstimateAction $price,
        private ChargeApiEstimateAction $charge,
        private ReserveCreditsAction $reserve,
        private ModerationGate $moderation,
        private ImageIngest $images,
        private SandboxResponder $sandbox,
        private PendingPhotos $photos,
    ) {}

    /** @param array<string, mixed> $data the validated body */
    public function __invoke(Request $request, array $data, ?ApiEstimate $parent): JsonResponse
    {
        $started = (int) hrtime(true);
        [$text, $messages] = $this->input->said($data);
        if (SandboxResponder::isSandbox($text)) {
            return $this->sandbox($request, $data, (string) $text);
        }

        $draft = $this->draft($request, $data, $parent, $text, $messages);
        $this->review($draft);
        $weight = $this->weight($draft);
        $held = $this->hold($draft, $weight);

        return $draft->async ? $this->queue($request, $draft, $held, $weight) : $this->priceNow($draft, $held, $weight, $started);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{role: string, content: string}>  $messages
     */
    private function draft(Request $request, array $data, ?ApiEstimate $parent, ?string $text, array $messages): EstimateDraft
    {
        $tenant = $this->apiTenant();
        $key = $this->apiKey();
        if (! $key->isLive()) {
            $this->takeTestEstimate($tenant);
        }

        $where = $this->where($tenant, $data);
        $photos = $this->images->read($this->input->images($data));

        return new EstimateDraft($tenant, $key, $text, $messages, $photos, $where, $this->input->options($data), $parent, ($data['mode'] ?? 'sync') === 'async', [
            'api_tenant_id' => $tenant->id, 'api_key_id' => $key->id, 'environment' => $key->environment->value, 'region_code' => $where[0],
            'currency' => $where[1], 'locale' => $where[2], 'input_kind' => $this->kind($photos['kept'] !== [], $messages !== []),
            'input_text' => $text, 'input_messages' => $messages === [] ? null : $messages, 'input_images' => $photos['kept'] === [] ? null : $photos['kept'],
            'input_hash' => hash('sha256', EstimateDraft::words($text, $messages).'|'.implode(',', array_column($photos['kept'], 'sha256'))), 'parent_estimate_id' => $parent?->id, 'api_tenant_customer_id' => $this->customer($data, $tenant, $key) ?? $parent?->api_tenant_customer_id,
            'idempotency_key' => $request->header('Idempotency-Key'), 'metadata' => $data['metadata'] ?? null, 'expires_at' => $this->expiry($tenant),
        ]);
    }

    /**
     * The tenant's customer an estimate is linked to, by customer_id; only with the Records add-on.
     *
     * @param  array<string, mixed>  $data
     */
    private function customer(array $data, ApiTenant $tenant, ApiKey $key): ?int
    {
        if (! is_string($data['customer_id'] ?? null)) {
            return null;
        }

        $customer = $tenant->records_addon
            ? ApiTenantCustomer::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->where('environment', $key->environment->value)->where('public_id', $data['customer_id'])->first()
            : null;
        if (! $customer instanceof ApiTenantCustomer) {
            throw Problem::make('validation_failed', 'customer_id is not a customer of this account in this environment. Customers need the Records add-on.', 'customer_id', extra: ['errors' => [['param' => 'customer_id', 'code' => 'invalid', 'detail' => 'Unknown customer.']]]);
        }

        return $customer->id;
    }

    private function kind(bool $photos, bool $conversation): string
    {
        if ($photos) {
            return 'images';
        }

        return $conversation ? 'messages' : 'text';
    }

    /** Content review before anything is held or priced; a refused request is kept as rejected, and nothing is charged. */
    private function review(EstimateDraft $draft): void
    {
        if (! $this->moderation->allows($draft->said(), $draft->photos['urls'])) {
            ApiEstimate::create([...$draft->row, 'status' => 'rejected', 'decline_reason' => 'content_rejected']);
            throw Problem::make('content_rejected', 'This request did not pass content review. Remove that content and send a new request; nothing was charged.', 'input');
        }
    }

    private function weight(EstimateDraft $draft): int
    {
        // The weights' names carry a dot, so they are read from the array, not by config()'s dot path.
        $weights = (array) config('platform.credits.weights');
        $name = $draft->parent instanceof ApiEstimate ? 'estimate.followup' : ($draft->photos['urls'] === [] ? 'estimate.text' : 'estimate.photo');
        $weight = (int) $weights[$name];
        if ($weight <= 0) {
            throw Problem::make('internal_error', 'This operation has no price set.');
        }

        return $weight;
    }

    /** A live key holds the credits now; an async hold lasts until the job has had its chance. */
    private function hold(EstimateDraft $draft, int $weight): ?CreditHold
    {
        if (! $draft->key->isLive()) {
            return null;
        }

        $until = $draft->async ? now()->addMinutes((int) config('platform.async.hold_minutes')) : null;

        try {
            $held = $this->reserve->execute($draft->tenant, $weight, until: $until);
        } catch (MonthlyCapReached $monthlyCapReached) {
            throw Problem::make('monthly_cap_reached', "This request needs {$weight} credits; ".number_format($monthlyCapReached->spent).' of the monthly cap of '.number_format($monthlyCapReached->cap).' are spent. The cap resets on '.$monthlyCapReached->resetsAt->format('Y-m-d').'.', extra: ['resets_at' => $monthlyCapReached->resetsAt->format(DATE_ATOM)]);
        }

        if (! $held instanceof CreditHold) {
            throw Problem::make('insufficient_credits', "This request needs {$weight} credits; the balance is ".number_format($draft->tenant->creditBalance()).'.');
        }

        return $held;
    }

    private function queue(Request $request, EstimateDraft $draft, ?CreditHold $held, int $weight): JsonResponse
    {
        $estimate = ApiEstimate::create([...$draft->row, 'status' => 'processing', 'credits_charged' => 0, 'model_calls' => 0]);
        $request->attributes->set('platform.async_estimate', $estimate->id);
        $this->photos->put($estimate->public_id, $draft->photos['urls']);
        dispatch(new RunApiEstimateJob($draft->tenant->id, $estimate->id, $held?->id, resolve(AiContext::class)->traceId(), $draft->options));

        return new JsonResponse(EstimateResource::of($estimate), 202, ['X-Credits-Held' => (string) ($held instanceof CreditHold ? $weight : 0)]);
    }

    private function priceNow(EstimateDraft $draft, ?CreditHold $held, int $weight, int $started): JsonResponse
    {
        $columns = $this->price->execute($draft->tenant, $draft->where, $draft->text, $draft->messages, $draft->photos['urls'], $draft->options, $held, $weight, $started, $draft->row['environment']);
        $estimate = ApiEstimate::create([...$draft->row, ...$columns]);
        $this->charge->execute($draft->tenant, $estimate, $held);
        $live = $draft->key->isLive();

        return new JsonResponse(EstimateResource::of($estimate), 200, [
            'X-Credits-Used' => (string) ($live ? $weight : 0),
            ...($live ? ['X-Credits-Remaining' => (string) $draft->tenant->creditBalance()] : []),
        ]);
    }

    /**
     * input.text "sandbox:<entry>" with a test key: the entry's fixed answer, without the model. The async
     * entries answer 202 and finish in RunApiEstimateJob, so a client can test both modes.
     *
     * @param  array<string, mixed>  $data
     */
    private function sandbox(Request $request, array $data, string $text): JsonResponse
    {
        $tenant = $this->apiTenant();
        if ($this->apiKey()->isLive()) {
            throw Problem::make('sandbox_input_on_live', 'sandbox: inputs work only with a test key. Use a key that starts with hw_test_.', 'input.text');
        }

        $this->takeTestEstimate($tenant);
        $answer = $this->sandbox->answer($text);
        $async = in_array(SandboxResponder::entry($text), SandboxResponder::ASYNC, true);
        $estimate = ApiEstimate::create([
            'api_tenant_id' => $tenant->id, 'api_key_id' => $this->apiKey()->id, 'environment' => 'test', 'region_code' => $answer['region'] ?? $tenant->region_code,
            'currency' => $answer['currency'] ?? $tenant->currency, 'locale' => $answer['locale'] ?? $tenant->locale, 'input_kind' => 'sandbox',
            'input_text' => $text, 'input_hash' => hash('sha256', $text), 'quote' => $answer, 'status' => $answer['status'] ?? 'priced', 'credits_charged' => 0, 'model_calls' => 0,
            'idempotency_key' => $request->header('Idempotency-Key'), 'metadata' => $data['metadata'] ?? null, 'expires_at' => $this->expiry($tenant),
            'api_tenant_customer_id' => $this->customer($data, $tenant, $this->apiKey()),
        ]);
        if ($async) {
            dispatch(new RunApiEstimateJob($tenant->id, $estimate->id, null));
        }

        return new JsonResponse(EstimateResource::of($estimate), $async ? 202 : 200, $async ? ['X-Credits-Held' => '0'] : ['X-Credits-Used' => '0']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: string, 1: string, 2: string} region, currency, locale
     */
    private function where(ApiTenant $tenant, array $data): array
    {
        $region = PricingRegion::where('code', $data['region'] ?? $tenant->region_code)->firstOrFail();
        $currency = strtoupper(is_string($data['currency'] ?? null) ? $data['currency'] : (string) $region->currency);
        if ($currency !== $region->currency) {
            throw Problem::make('validation_failed', "{$region->code} is priced in {$region->currency}.", 'currency', extra: ['errors' => [['param' => 'currency', 'code' => 'mismatch', 'detail' => "Use {$region->currency} for {$region->code}."]]]);
        }

        $locale = is_string($data['locale'] ?? null) ? $data['locale'] : ($tenant->locale ?? $region->default_locale);

        return [(string) $region->code, $currency, (string) $locale];
    }

    private function takeTestEstimate(ApiTenant $tenant): void
    {
        if (! $tenant->takeTestEstimate()) {
            throw Problem::make('sandbox_daily_cap_reached', 'Test keys make up to '.ApiTenant::testEstimateCap().' estimates a day.');
        }
    }

    private function expiry(ApiTenant $tenant): DateTimeInterface
    {
        return now()->addDays(min((int) $tenant->retention_days, (int) config('platform.retention.max_retention_days')));
    }
}
