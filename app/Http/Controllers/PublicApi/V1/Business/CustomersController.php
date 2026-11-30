<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1\Business;

use App\Exceptions\PublicApi\Problem;
use App\Http\Controllers\PublicApi\V1\Business\Concerns\ServesTheBusiness;
use App\Models\AppCustomer;
use App\Models\AppJob;
use App\Support\ValidInput;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** The pro's customers, the ones the app keeps, through the Business API. */
final class CustomersController
{
    use ServesTheBusiness;

    private const array FIELDS = ['first_name', 'last_name', 'phone', 'email', 'address', 'notes'];

    public function index(Request $request): JsonResponse
    {
        return $this->page($request, $this->mine(), $this->present(...));
    }

    public function store(Request $request): JsonResponse
    {
        $data = ValidInput::of($request->all(), $this->rules(true));
        $customer = new AppCustomer;
        $customer->fill([...$data, 'user_id' => $this->subject()->userId, 'client_id' => (string) Str::uuid(), 'updated_at_ms' => now()->getTimestampMs()])->save();

        return new JsonResponse($this->present($customer), 201);
    }

    public function show(string $id): JsonResponse
    {
        return new JsonResponse($this->present($this->one($this->mine(), $id, 'customer')));
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $customer = $this->one($this->mine(), $id, 'customer');
        $customer->forceFill([...ValidInput::of($request->all(), $this->rules(false)), 'updated_at_ms' => now()->getTimestampMs()])->save();

        return new JsonResponse($this->present($customer));
    }

    public function destroy(string $id): Response
    {
        $customer = $this->one($this->mine(), $id, 'customer');
        if (AppJob::query()->where('user_id', $this->subject()->userId)->where('app_customer_id', $customer->id)->exists()) {
            throw Problem::make('customer_has_jobs', 'This customer has jobs. Delete or move them first.');
        }

        $customer->forceFill(['updated_at_ms' => now()->getTimestampMs()])->save();
        $customer->delete();

        return response()->noContent();
    }

    /** @return Builder<AppCustomer> */
    private function mine(): Builder
    {
        return AppCustomer::query()->where('user_id', $this->subject()->userId);
    }

    /** @return array<string, list<string>> */
    private function rules(bool $creating): array
    {
        $rules = ['first_name' => ['string', 'max:120'], 'last_name' => ['nullable', 'string', 'max:120'], 'phone' => ['nullable', 'string', 'max:32'], 'email' => ['nullable', 'email', 'max:191'], 'address' => ['nullable', 'string', 'max:255'], 'notes' => ['nullable', 'string', 'max:5000']];
        $rules['first_name'] = [$creating ? 'required' : 'sometimes', ...$rules['first_name']];

        return array_intersect_key($rules, array_flip(self::FIELDS));
    }

    /** @return array<string, mixed> */
    private function present(AppCustomer $customer): array
    {
        return [
            'id' => $customer->publicId(), 'object' => 'customer',
            'first_name' => $customer->first_name, 'last_name' => $customer->last_name, 'phone' => $customer->phone,
            'email' => $customer->email, 'address' => $customer->address, 'notes' => $customer->notes,
            'created_at' => $this->at($customer->created_at), 'updated_at' => $this->at($customer->updated_at),
        ];
    }
}
