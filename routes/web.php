<?php

use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CounterController;
use App\Http\Controllers\CurrentBusinessController;
use App\Http\Controllers\InvitationAcceptanceController;
use App\Http\Controllers\JoinController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\ProgramPosterController;
use App\Http\Controllers\ProgramQrCodeController;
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

Route::get('join/{program:slug}', [JoinController::class, 'show'])->name('join.show');
Route::post('join/{program:slug}', [JoinController::class, 'store'])->middleware('throttle:join')->name('join.store');
Route::get('join/{program:slug}/card', [JoinController::class, 'card'])->name('join.card');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('businesses/create', [BusinessController::class, 'create'])->name('businesses.create');
    Route::post('businesses', [BusinessController::class, 'store'])->name('businesses.store');
    Route::put('current-business', [CurrentBusinessController::class, 'update'])->name('current-business.update');

    Route::middleware(EnsureCurrentBusiness::class)->group(function () {
        Route::inertia('dashboard', 'dashboard')->name('dashboard');

        Route::get('counter', [CounterController::class, 'show'])->name('counter.show');
        Route::post('counter/enrollments/{enrollment}/stamp', [CounterController::class, 'stamp'])->name('counter.stamp');
        Route::post('counter/enrollments/{enrollment}/redeem', [CounterController::class, 'redeem'])->name('counter.redeem');

        Route::resource('programs', ProgramController::class)->only(['index', 'create', 'store', 'edit', 'update']);
        Route::get('programs/{program}/qr.{format}', [ProgramQrCodeController::class, 'show'])->name('programs.qr');
        Route::get('programs/{program}/poster', [ProgramPosterController::class, 'show'])->name('programs.poster');
    });
});

require __DIR__.'/settings.php';
