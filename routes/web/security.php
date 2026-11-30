<?php

declare(strict_types=1);

use App\Http\Controllers\Web\Security\PasswordConfirmationController;
use App\Http\Controllers\Web\Security\TwoFactorChallengeController;
use App\Http\Controllers\Web\Security\TwoFactorController;
use Illuminate\Support\Facades\Route;

/*
| Signing in with a second step, confirming the password before a sensitive change, and the
| authenticator app itself (E3 B6). Outside the portal's role groups, so admins reach them too.
*/

Route::get('/login/two-factor', [TwoFactorChallengeController::class, 'show'])->name('login.two-factor');
Route::post('/login/two-factor', [TwoFactorChallengeController::class, 'store'])->middleware('throttle:5,1')->name('login.two-factor.store');

Route::middleware('auth')->group(function (): void {
    Route::post('/portal/account/security/confirm-password', [PasswordConfirmationController::class, 'store'])
        ->middleware('throttle:10,1')->name('portal.security.confirm-password');

    Route::view('/account/two-factor', 'web.auth.two-factor-setup')->name('account.two-factor');
    Route::get('/account/two-factor/status', [TwoFactorController::class, 'show'])->name('account.two-factor.status');
    Route::post('/account/two-factor', [TwoFactorController::class, 'store'])->middleware('password.confirm')->name('account.two-factor.store');
    Route::post('/account/two-factor/confirm', [TwoFactorController::class, 'confirm'])->middleware('throttle:10,1')->name('account.two-factor.confirm');
    Route::post('/account/two-factor/recovery-codes', [TwoFactorController::class, 'recoveryCodes'])->middleware('password.confirm')->name('account.two-factor.recovery-codes');
    Route::delete('/account/two-factor', [TwoFactorController::class, 'destroy'])->middleware('password.confirm')->name('account.two-factor.destroy');
});
