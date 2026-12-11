<?php

use App\Http\Controllers\BusinessController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\StaffController;
use App\Http\Middleware\EnsureCurrentBusiness;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');

    Route::inertia('settings/language', 'settings/language')->name('language.edit');

    Route::middleware(EnsureCurrentBusiness::class)->group(function () {
        Route::get('settings/business', [BusinessController::class, 'edit'])->name('business.edit');
        Route::patch('settings/business', [BusinessController::class, 'update'])->name('business.update');

        Route::get('settings/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::post('settings/staff/invitations', [InvitationController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('invitations.store');
        Route::delete('settings/staff/invitations/{invitation}', [InvitationController::class, 'destroy'])->name('invitations.destroy');
        Route::delete('settings/staff/{membership}', [StaffController::class, 'destroy'])->name('staff.destroy');
    });
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
