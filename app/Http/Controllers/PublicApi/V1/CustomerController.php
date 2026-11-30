<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1;

use App\Exceptions\PublicApi\Problem;
use App\Http\Controllers\PublicApi\V1\Concerns\StrictParams;
use App\Http\Resources\PublicApi\CustomerResource;
use App\Http\Resources\PublicApi\EstimateResource;
use App\Models\Platform\ApiEstimate;
use App\Models\Platform\ApiTenantCustomer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** /v1/customers: the end customers a tenant keeps with the Records add-on, in the key's environment. */
final readonly class CustomerController
{
    use StrictParams;

    private const array FIELDS = ['external_id', 'name', 'phone', 'email', 'address', 'region_code', 'notes', 'metadata'];

    public function index(Request $request): JsonResponse
    {
        $this->onlyParams($request, ['limit', 'starting_after', 'external_id']);
        $query = ApiTenantCustomer::query()->where('environment', $this->environment())->withCount('estimates');
        if ($request->filled('external_id')) {
            $query->where('external_id', $request->string('external_id')->toString());
        }

        return $this->page($request, $query, $this->find(...), static fn (ApiTenantCustomer $c): array => CustomerResource::of($c));
    }

    public function store(Request $request): JsonResponse
    {
        $this->onlyParams($request, self::FIELDS, 'body');
        $data = $this->validated($request, creating: true);
        $tenant = $this->apiTenant();
        if (! $tenant->hasRoomForRecords($this->environment())) {
            throw Problem::make('records_cap_reached', 'This environment already keeps '.number_format((int) config('platform.limits.records_cap')).' customers and records. Delete the ones the account no longer needs.');
        }

        try {
            $customer = new ApiTenantCustomer;
            $customer->fill($data)->forceFill(['api_tenant_id' => $tenant->id, 'environment' => $this->environment()])->save();
        } catch (UniqueConstraintViolationException) {
            throw $this->taken();
        }

        return new JsonResponse(CustomerResource::of($customer), 201);
    }

    public function show(string $id): JsonResponse
    {
        return new JsonResponse(CustomerResource::of($this->find($id)));
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $this->onlyParams($request, self::FIELDS, 'body');
        $customer = $this->find($id);
        try {
            $customer->update($this->validated($request, creating: false));
        } catch (UniqueConstraintViolationException) {
            throw $this->taken();
        }

        return new JsonResponse(CustomerResource::of($customer->refresh()));
    }

    /** Gone at once with its phone and email; the estimates it was linked to stay and lose the link. */
    public function destroy(string $id): Response
    {
        $this->find($id)->delete();

        return response()->noContent();
    }

    public function estimates(Request $request, string $id): JsonResponse
    {
        $this->onlyParams($request, ['limit', 'starting_after']);
        $customer = $this->find($id);
        $query = ApiEstimate::query()->with('customer:id,public_id')->where('api_tenant_customer_id', $customer->id)->where('status', '!=', 'rejected');
        $find = fn (string $estimate): ApiEstimate => (clone $query)->where('public_id', $estimate)->first()
            ?? throw Problem::make('not_found', 'No estimate of this customer with this id.', 'starting_after');

        return $this->page($request, $query, $find, static fn (ApiEstimate $e): array => EstimateResource::of($e));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, bool $creating): array
    {
        $present = $creating ? 'required' : 'sometimes';

        /** @var array<string, mixed> */
        return Validator::make($request->all(), [
            'external_id' => [$present, 'string', 'max:120', 'regex:/^[A-Za-z0-9._:@-]+$/'],
            'name' => ['sometimes', 'nullable', 'string', 'max:160'],
            'phone' => ['sometimes', 'nullable', 'string', 'regex:/^\+[1-9]\d{6,14}$/'],
            'email' => ['sometimes', 'nullable', 'string', 'email', 'max:254'],
            'address' => ['sometimes', 'nullable', 'array:line1,line2,city,region,postal_code,country'],
            'address.*' => ['nullable', 'string', 'max:160'],
            'region_code' => ['sometimes', 'nullable', 'string', Rule::exists('pricing_regions', 'code')],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'metadata' => ['sometimes', 'nullable', 'array', 'max:20'],
            'metadata.*' => ['nullable', 'string', 'max:500'],
        ], [
            'external_id.regex' => 'external_id uses letters, digits and . _ : @ - only.',
            'phone.regex' => 'phone is in E.164 form, like +16015550123.',
        ])->validate();
    }

    private function taken(): Problem
    {
        return Problem::make('validation_failed', 'A customer with this external_id already exists in this environment.', 'external_id', extra: ['errors' => [['param' => 'external_id', 'code' => 'taken', 'detail' => 'external_id is already used.']]]);
    }

    private function find(string $id): ApiTenantCustomer
    {
        return ApiTenantCustomer::query()->where('public_id', $id)->where('environment', $this->environment())->withCount('estimates')->first()
            ?? throw Problem::make('not_found', 'No customer with this id. A test key reads test customers and a live key reads live ones.', 'id');
    }
}
