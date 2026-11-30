<?php

declare(strict_types=1);

use App\Http\Controllers\PublicApi\V1\Business\AppDisconnectController;
use App\Http\Controllers\PublicApi\V1\Business\CalendarController;
use App\Http\Controllers\PublicApi\V1\Business\JobsController;
use App\Http\Controllers\PublicApi\V1\Business\MessagesController;
use App\Http\Controllers\PublicApi\V1\Business\MoneyRecordsController;
use App\Http\Controllers\PublicApi\V1\Business\ReferralsController;
use App\Http\Controllers\PublicApi\V1\Business\ReputationController;
use App\Http\Controllers\PublicApi\V1\Business\SocialController;
use Illuminate\Support\Facades\Route;

// The Business API (E4 B11): a pro's own business, with a key from the contractor portal. No route spends credits.
// /v1/customers is served from routes/platform-v1.php, which answers by the key's kind.

$read = static fn (string $scope): string => 'platform.scope:'.$scope;
$write = static fn (string $scope): array => ['platform.scope:'.$scope, 'platform.idempotency:optional'];

// Home
Route::get('jobs', [JobsController::class, 'index'])->middleware($read('jobs:read'));
Route::post('jobs', [JobsController::class, 'store'])->middleware($write('jobs:write'));
Route::get('jobs/{id}', [JobsController::class, 'show'])->middleware($read('jobs:read'));
Route::patch('jobs/{id}', [JobsController::class, 'update'])->middleware($read('jobs:write'));
Route::get('jobs/{id}/photos', [JobsController::class, 'photos'])->middleware($read('jobs:read'));
Route::get('contractor-estimates', [MoneyRecordsController::class, 'estimates'])->middleware($read('estimates:read'));
Route::post('contractor-estimates', [MoneyRecordsController::class, 'storeEstimate'])->middleware($write('estimates:write'));
Route::get('contractor-estimates/{id}', [MoneyRecordsController::class, 'showEstimate'])->middleware($read('estimates:read'));
Route::get('invoices', [MoneyRecordsController::class, 'invoices'])->middleware($read('estimates:read'));
Route::get('invoices/{id}', [MoneyRecordsController::class, 'showInvoice'])->middleware($read('estimates:read'));
Route::get('receipts', [MoneyRecordsController::class, 'receipts'])->middleware($read('estimates:read'));
Route::get('mileage', [MoneyRecordsController::class, 'mileage'])->middleware($read('estimates:read'));

// Calendar
Route::get('availability', [CalendarController::class, 'availability'])->middleware($read('schedule:read'));
Route::put('availability', [CalendarController::class, 'updateAvailability'])->middleware($read('schedule:write'));
Route::get('appointments', [CalendarController::class, 'appointments'])->middleware($read('schedule:read'));
Route::post('appointments', [CalendarController::class, 'storeAppointment'])->middleware($write('schedule:write'));
Route::get('appointments/{id}', [CalendarController::class, 'showAppointment'])->middleware($read('schedule:read'));
Route::patch('appointments/{id}', [CalendarController::class, 'updateAppointment'])->middleware($read('schedule:write'));
Route::delete('appointments/{id}', [CalendarController::class, 'cancelAppointment'])->middleware($read('schedule:write'));
Route::get('block-offs', [CalendarController::class, 'blockOffs'])->middleware($read('schedule:read'));
Route::post('block-offs', [CalendarController::class, 'storeBlockOff'])->middleware($write('schedule:write'));
Route::delete('block-offs/{id}', [CalendarController::class, 'destroyBlockOff'])->middleware($read('schedule:write'));

// Messenger
Route::get('threads', [MessagesController::class, 'threads'])->middleware($read('messages:read'));
Route::get('threads/{id}/messages', [MessagesController::class, 'messages'])->middleware($read('messages:read'));
Route::post('threads/{id}/messages', [MessagesController::class, 'send'])->middleware($write('messages:write'));

// Reputation and the social network
Route::get('reviews/google', ReputationController::class)->middleware($read('reviews:read'));
Route::get('profile', [SocialController::class, 'profile'])->middleware($read('social:read'));
Route::patch('profile', [SocialController::class, 'updateProfile'])->middleware($read('social:write'));
Route::get('feed', [SocialController::class, 'feed'])->middleware($read('social:read'));
Route::post('feed/posts', [SocialController::class, 'storePost'])->middleware($write('social:write'));
Route::get('feed/posts/{id}', [SocialController::class, 'showPost'])->middleware($read('social:read'));
Route::delete('feed/posts/{id}', [SocialController::class, 'destroyPost'])->middleware($read('social:write'));
Route::post('feed/posts/{id}/reactions', [SocialController::class, 'react'])->middleware($write('social:write'));
Route::delete('feed/posts/{id}/reactions/{kind}', [SocialController::class, 'unreact'])->middleware($read('social:write'));
Route::get('connections', [SocialController::class, 'connections'])->middleware($read('social:read'));
Route::get('referrals', [ReferralsController::class, 'index'])->middleware($read('social:read'));
Route::post('referrals', [ReferralsController::class, 'store'])->middleware($write('social:write'));
Route::post('referrals/{id}/accept', [ReferralsController::class, 'accept'])->middleware($write('social:write'));

// An app with an OAuth token ends its own access.
Route::post('app/disconnect', AppDisconnectController::class);
