<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use Illuminate\Support\Facades\Route;

// Geen openbare registratie: accounts worden uitsluitend door een leidinggevende aangemaakt (OWASP A01/A07).

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('wachtwoord-vergeten', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('wachtwoord-vergeten', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.email');

    Route::get('wachtwoord-instellen/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('wachtwoord-instellen', [NewPasswordController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('bevestig-wachtwoord', [ConfirmablePasswordController::class, 'show'])->name('password.confirm');
    Route::post('bevestig-wachtwoord', [ConfirmablePasswordController::class, 'store'])->middleware('throttle:6,1');

    Route::put('wachtwoord', [PasswordController::class, 'update'])->middleware('throttle:6,1')->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
