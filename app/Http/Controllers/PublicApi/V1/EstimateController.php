<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1;

use App\Actions\Platform\DeleteApiEstimateAction;
use App\Exceptions\PublicApi\Problem;
use App\Http\Controllers\PublicApi\V1\Concerns\StrictParams;
use App\Http\Controllers\PublicApi\V1\Estimating\CreateEstimate;
use App\Http\Controllers\PublicApi\V1\Estimating\EstimateInput;
use App\Http\Resources\PublicApi\EstimateResource;
use App\Models\Platform\ApiEstimate;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Throwable;

/** /v1/estimates: creating one is CreateEstimate's; here are the follow-up, the list, the read and the deletion. */
final readonly class EstimateController
{
    use StrictParams;

    public function __construct(
        private EstimateInput $input,
        private CreateEstimate $create,
        private DeleteApiEstimateAction $delete,
    ) {}

    public function store(Request $request): JsonResponse
    {
        return ($this->create)($request, $this->input->validated($request, followUp: false), null);
    }

    public function followUp(Request $request, string $id): JsonResponse
    {
        $parent = $this->find($id);
        $data = $this->input->validated($request, followUp: true);
        // The earlier exchange, then what the customer says now; photos come back as what they showed.
        $shown = Typed::filled(data_get($parent->vision_description, 'job_text'));
        $data['input'] = [...Typed::keyed($data['input'] ?? null), 'messages' => [
            ...($shown !== null ? [['role' => 'customer', 'content' => 'What the photos show: '.$shown]] : []),
            ...(($parent->input_text ?? '') !== '' ? [['role' => 'customer', 'content' => $parent->input_text]] : []),
            ...(array) ($parent->input_messages ?? []),
            ...(($parent->question ?? '') !== '' ? [['role' => 'assistant', 'content' => $parent->question]] : []),
            ...Typed::list(data_get($data, 'input.messages')),
        ]];
        $data['region'] ??= $parent->region_code;
        $data['currency'] ??= $parent->currency;
        $data['locale'] ??= $parent->locale;

        return ($this->create)($request, $data, $parent);
    }

    public function index(Request $request): JsonResponse
    {
        $this->onlyParams($request, ['limit', 'starting_after', 'status', 'from', 'to']);
        $limit = $this->limit($request);
        $query = ApiEstimate::query()->with('customer:id,public_id')->where('environment', $this->environment())->where('status', '!=', 'rejected')->latest()->orderByDesc('id');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('from')) {
            $query->where('created_at', '>=', $this->date($request, 'from'));
        }

        if ($request->filled('to')) {
            $query->where('created_at', '<=', $this->date($request, 'to')->endOfDay());
        }

        if ($request->filled('starting_after')) {
            $after = $this->find($request->string('starting_after')->toString());
            $query->where(fn (Builder $q): Builder => $q->where('created_at', '<', $after->created_at)
                ->orWhere(fn (Builder $q): \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder => $q->where('created_at', $after->created_at)->where('id', '<', $after->id)));
        }

        $rows = $query->limit($limit + 1)->get();

        return new JsonResponse([
            'object' => 'list',
            'data' => $rows->take($limit)->map(fn (ApiEstimate $e): array => EstimateResource::of($e))->values(),
            'has_more' => $rows->count() > $limit,
        ]);
    }

    public function show(string $id): JsonResponse
    {
        return new JsonResponse(EstimateResource::of($this->find($id)));
    }

    public function destroy(string $id): Response
    {
        // Gone at once with all it held (GDPR), its follow-ups, replays, events and stored bodies included.
        ($this->delete)($this->find($id));

        return response()->noContent();
    }

    private function find(string $id): ApiEstimate
    {
        // A test key sees test estimates, a live key live ones.
        return ApiEstimate::where('public_id', $id)->where('environment', $this->environment())->where('status', '!=', 'rejected')->first()
            ?? throw Problem::make('not_found', 'No estimate with this id. A test key reads test estimates and a live key reads live ones.', 'id');
    }

    private function date(Request $request, string $name): Carbon
    {
        try {
            return Date::parse(Typed::string($request->query($name)))->startOfDay();
        } catch (Throwable) {
            throw Problem::make('invalid_request', "{$name} is a date like 2026-10-05.", $name);
        }
    }
}
