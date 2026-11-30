<?php

declare(strict_types=1);

use App\Http\Controllers\Oauth\ApproveConsentController;
use App\Http\Middleware\RequirePkce;
use App\Support\Typed;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\Http\Controllers\AccessTokenController;
use Laravel\Passport\Http\Controllers\AuthorizationController;
use Laravel\Passport\Http\Controllers\DenyAuthorizationController;

// OAuth (E4 B12): the consent with the portal's session on the web host, the token on the API host.
Route::middleware(['web', 'auth'])->group(static function (): void {
    Route::get('/oauth/authorize', [AuthorizationController::class, 'authorize'])->middleware([RequirePkce::class, 'throttle:oauth-authorize'])->name('passport.authorizations.authorize');
    Route::post('/oauth/authorize', ApproveConsentController::class)->middleware('throttle:oauth-authorize')->name('passport.authorizations.approve');
    Route::delete('/oauth/authorize', [DenyAuthorizationController::class, 'deny'])->name('passport.authorizations.deny');
});

Route::domain(Typed::string(config('platform.host')))->group(static function (): void {
    Route::post('/oauth/token', [AccessTokenController::class, 'issueToken'])->middleware('throttle:oauth-token')->name('passport.token');
});
