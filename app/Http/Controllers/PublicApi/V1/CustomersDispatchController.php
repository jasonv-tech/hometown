<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1;

use App\Enums\Platform\ApiTenantKind;
use App\Exceptions\PublicApi\Problem;
use App\Http\Controllers\PublicApi\V1\Business\CustomersController as BusinessCustomers;
use App\Http\Middleware\PublicApi\ResolveBusinessSubject;
use App\Models\Platform\ApiCaller;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiTenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * /v1/customers answers by the key's kind: an Estimate API account reaches its Records customers (E3), a pro's
 * business key the customers the app keeps. Each side checks its own scope and add-on.
 */
final class CustomersDispatchController
{
    public function index(Request $request): JsonResponse
    {
        return $this->business() ? $this->guard('customers:read')->index($request) : $this->records()->index($request);
    }

    public function store(Request $request): JsonResponse
    {
        return $this->business() ? $this->guard('customers:write')->store($request) : $this->records()->store($request);
    }

    public function show(string $id): JsonResponse
    {
        return $this->business() ? $this->guard('customers:read')->show($id) : $this->records()->show($id);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        return $this->business() ? $this->guard('customers:write')->update($request, $id) : $this->records()->update($request, $id);
    }

    public function destroy(string $id): Response
    {
        return $this->business() ? $this->guard('customers:write')->destroy($id) : $this->records()->destroy($id);
    }

    private function business(): bool
    {
        return ApiCaller::tenantOrNull()?->kind === ApiTenantKind::Business;
    }

    private function guard(string $scope): BusinessCustomers
    {
        $key = ApiCaller::keyOrNull();
        $tenant = ApiCaller::tenantOrNull();
        if (! $key instanceof ApiKey || ! $tenant instanceof ApiTenant || $tenant->company_id === null) {
            throw Problem::make('business_key_required', 'The Business API takes a key made in your contractor portal under Developer.');
        }

        app()->instance('platform.subject', ResolveBusinessSubject::subjectOf($key, $tenant));
        if (! $key->allows($scope)) {
            throw Problem::make('scope_missing', "This credential needs the {$scope} scope.", 'scope');
        }

        return resolve(BusinessCustomers::class);
    }

    private function records(): CustomerController
    {
        if (ApiCaller::tenantOrNull()?->records_addon !== true) {
            throw Problem::make('scope_missing', 'This operation is part of the Records add-on, which is off for this account. Once it is on, keys with every other scope gain the Records scopes.', 'scope');
        }

        if (! ApiCaller::key()->allows('customers:write')) {
            throw Problem::make('scope_missing', 'This credential needs the customers:write scope.', 'scope');
        }

        return resolve(CustomerController::class);
    }
}
