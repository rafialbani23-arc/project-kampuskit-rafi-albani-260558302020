<?php

use App\Http\Controllers\Auth\AccountRecoveryController as Recovery;
use App\Http\Controllers\Auth\AccountSecurityController as Security;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [Recovery::class, 'forgot'])->name('password.request');
    Route::post('/forgot-password', [Recovery::class, 'sendReset'])->middleware('throttle:account-mail')->name('password.email');
    Route::get('/reset-password/{token}', [Recovery::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [Recovery::class, 'reset'])->middleware('throttle:account-security')->name('password.update');
});
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [Recovery::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [Recovery::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [Recovery::class, 'resend'])->middleware('throttle:account-mail')->name('verification.send');
    Route::get('/account/security', [Security::class, 'index'])->name('account.security.index');
    Route::post('/account/security/two-factor', [Security::class, 'enable'])->middleware('throttle:account-security')->name('account.security.enable');
    Route::post('/account/security/two-factor/confirm', [Security::class, 'confirm'])->middleware('throttle:account-security')->name('account.security.confirm');
    Route::post('/account/security/recovery-codes', [Security::class, 'recovery'])->middleware('throttle:account-security')->name('account.security.recovery');
    Route::delete('/account/security/two-factor', [Security::class, 'disable'])->middleware('throttle:account-security')->name('account.security.disable');
    Route::get('/two-factor-challenge', [Security::class, 'challenge'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [Security::class, 'verify'])->middleware('throttle:account-security')->name('two-factor.verify');
});
