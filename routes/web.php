<?php

use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CurrentBusinessController;
use App\Http\Controllers\InvitationAcceptanceController;
use App\Http\Controllers\LocaleController;
use App\Http\Middleware\EnsureCurrentBusiness;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'welcome')->name('home');

Route::put('locale', [LocaleController::class, 'update'])->name('locale.update');

Route::get('invitations/{invitation:token}', [InvitationAcceptanceController::class, 'show'])
    ->middleware('signed')
    ->missing(fn () => Inertia::render('invitations/invalid'))
    ->name('invitations.show');

Route::post('invitations/{invitation:token}/accept', [InvitationAcceptanceController::class, 'store'])
    ->middleware('auth')
    ->name('invitations.accept');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('businesses/create', [BusinessController::class, 'create'])->name('businesses.create');
    Route::post('businesses', [BusinessController::class, 'store'])->name('businesses.store');
    Route::put('current-business', [CurrentBusinessController::class, 'update'])->name('current-business.update');

    Route::middleware(EnsureCurrentBusiness::class)->group(function () {
        Route::inertia('dashboard', 'dashboard')->name('dashboard');
    });
});

require __DIR__.'/settings.php';
