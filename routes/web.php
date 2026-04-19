<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\ConflictController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\VoterController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/login', fn () => Inertia::render('Auth/Login'))->name('login');
Route::get('/unauthorized', fn () => Inertia::render('Unauthorized'))->name('unauthorized');

Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('auth.google');
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');
Route::post('/logout', [GoogleController::class, 'logout'])->name('logout');

Route::middleware(['auth', 'whitelisted'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [DashboardController::class, 'search'])->name('search');

    Route::get('/voters', [VoterController::class, 'index'])->name('voters.index');
    Route::get('/voters/{voter}', [VoterController::class, 'show'])->name('voters.show');

    Route::get('/addresses', [AddressController::class, 'index'])->name('addresses.index');
    Route::get('/addresses/{address}', [AddressController::class, 'show'])->name('addresses.show');

    Route::get('/import', [ImportController::class, 'index'])->name('import.index');
    Route::post('/import', [ImportController::class, 'upload'])->name('import.upload');
    Route::get('/import/conflicts/{batch}', [ConflictController::class, 'index'])->name('import.conflicts');
    Route::post('/import/conflicts/resolve', [ConflictController::class, 'resolve'])->name('import.conflicts.resolve');
});
