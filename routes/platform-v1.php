<?php

declare(strict_types=1);

use App\Http\Controllers\PublicApi\V1\AccountController;
use App\Http\Controllers\PublicApi\V1\BillingCheckoutController;
use App\Http\Controllers\PublicApi\V1\CatalogueController;
use App\Http\Controllers\PublicApi\V1\CustomerController;
use App\Http\Controllers\PublicApi\V1\CustomersDispatchController;
use App\Http\Controllers\PublicApi\V1\EstimateController;
use App\Http\Controllers\PublicApi\V1\EventController;
use App\Http\Controllers\PublicApi\V1\PluginsController;
use App\Http\Controllers\PublicApi\V1\RecordController;
use App\Http\Controllers\PublicApi\V1\WebhookEndpointController;
use App\Http\Middleware\PublicApi\ApiRateLimit;
use App\Http\Middleware\PublicApi\AuthenticateApiKey;
use App\Http\Middleware\PublicApi\MeterApiRequest;
use App\Http\Middleware\PublicApi\NegotiateVersion;
use Illuminate\Support\Facades\Route;

/*
 * The Estimate API, v1, on config('platform.host'): a key in the Authorization
 * header and nothing else (bootstrap/app.php, the "platform" group).
 */
// The root answers without a key: which version this is and where its documentation and contract live.
Route::get('/', [AccountController::class, 'index'])->withoutMiddleware([AuthenticateApiKey::class, MeterApiRequest::class, NegotiateVersion::class, ApiRateLimit::class]);
Route::post('estimates', [EstimateController::class, 'store'])->middleware(['platform.scope:estimates:write', 'platform.idempotency:required']);
Route::get('estimates', [EstimateController::class, 'index'])->middleware('platform.scope:estimates:read');
Route::get('estimates/{id}', [EstimateController::class, 'show'])->middleware('platform.scope:estimates:read');
Route::delete('estimates/{id}', [EstimateController::class, 'destroy'])->middleware('platform.scope:estimates:write');
Route::post('estimates/{id}/follow-up', [EstimateController::class, 'followUp'])->middleware(['platform.scope:estimates:write', 'platform.idempotency:required']);
Route::get('tasks', [CatalogueController::class, 'tasks'])->middleware('platform.scope:tasks:read');
Route::get('regions', [CatalogueController::class, 'regions'])->middleware('platform.scope:tasks:read');
Route::get('usage', [AccountController::class, 'usage'])->middleware('platform.scope:usage:read');
Route::get('balance', [AccountController::class, 'balance'])->middleware('platform.scope:usage:read');
Route::get('me', [AccountController::class, 'me']);
// Live keys only (test_key_on_live_route); the Checkout page credits nothing until the invoice is paid.
Route::post('billing/checkout', BillingCheckoutController::class)->middleware(['platform.scope:billing:manage', 'platform.idempotency']);
Route::middleware('platform.scope:webhooks:manage')->group(function (): void {
    Route::get('webhook_endpoints', [WebhookEndpointController::class, 'index']);
    // No Idempotency-Key here: a stored answer would keep the signing secret in clear and show it twice.
    Route::post('webhook_endpoints', [WebhookEndpointController::class, 'store']);
    Route::get('webhook_endpoints/{id}', [WebhookEndpointController::class, 'show']);
    Route::patch('webhook_endpoints/{id}', [WebhookEndpointController::class, 'update']);
    Route::delete('webhook_endpoints/{id}', [WebhookEndpointController::class, 'destroy']);
    Route::post('webhook_endpoints/{id}/rotate_secret', [WebhookEndpointController::class, 'rotateSecret']);
    Route::post('webhook_endpoints/{id}/test', [WebhookEndpointController::class, 'test']);
    Route::get('events', [EventController::class, 'index']);
    Route::get('events/{id}', [EventController::class, 'show']);
    Route::post('events/{id}/redeliver', [EventController::class, 'redeliver']);
});

// /v1/customers serves both kinds of key; each side checks its scope (and the Records add-on) itself.
Route::get('customers', [CustomersDispatchController::class, 'index']);
Route::post('customers', [CustomersDispatchController::class, 'store'])->middleware('platform.idempotency:optional');
Route::get('customers/{id}', [CustomersDispatchController::class, 'show']);
Route::patch('customers/{id}', [CustomersDispatchController::class, 'update']);
Route::delete('customers/{id}', [CustomersDispatchController::class, 'destroy']);

// The Records add-on (E3 B4): without it these answer 403 scope_missing and name the add-on.
Route::middleware('platform.records')->group(function (): void {
    Route::get('customers/{id}/estimates', [CustomerController::class, 'estimates'])->middleware('platform.scope:customers:write');
    Route::get('records/{collection}', [RecordController::class, 'index'])->middleware('platform.scope:records:read');
    Route::get('records/{collection}/{id}', [RecordController::class, 'show'])->middleware('platform.scope:records:read');
    Route::put('records/{collection}/{id}', [RecordController::class, 'put'])->middleware('platform.scope:records:write');
    Route::delete('records/{collection}/{id}', [RecordController::class, 'destroy'])->middleware('platform.scope:records:write');
});

// A developer's plugins (E4 B13): who installed them, and new versions for review.
Route::get('plugins/{id}/installs', [PluginsController::class, 'installs'])->middleware('platform.scope:plugins:read');
Route::post('plugins/{id}/submissions', [PluginsController::class, 'submit'])->middleware(['platform.scope:plugins:write', 'platform.idempotency:optional']);
