<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\CallCenterController;
use App\Http\Controllers\ConflictController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FieldOperativeController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\ObserverController;
use App\Http\Controllers\RoleController;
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
    Route::get('/voters/create', [VoterController::class, 'create'])->name('voters.create');
    Route::post('/voters', [VoterController::class, 'store'])->name('voters.store');
    Route::get('/voters/search-addresses', [VoterController::class, 'searchAddresses'])->name('voters.search-addresses');
    Route::get('/voters/{voter}', [VoterController::class, 'show'])->name('voters.show');
    Route::get('/voters/{voter}/edit', [VoterController::class, 'edit'])->name('voters.edit');
    Route::put('/voters/{voter}', [VoterController::class, 'update'])->name('voters.update');
    Route::post('/voters/{voter}/visits', [VoterController::class, 'storeVisit'])->name('voters.visits.store');

    Route::get('/addresses', [AddressController::class, 'index'])->name('addresses.index');
    Route::get('/addresses/{address}', [AddressController::class, 'show'])->name('addresses.show');

    Route::get('/import', [ImportController::class, 'index'])->name('import.index');
    Route::post('/import', [ImportController::class, 'upload'])->name('import.upload');
    Route::get('/import/conflicts/{batch}', [ConflictController::class, 'index'])->name('import.conflicts');
    Route::post('/import/conflicts/resolve', [ConflictController::class, 'resolve'])->name('import.conflicts.resolve');

    // Role switching
    Route::post('/role/switch', [RoleController::class, 'switch'])->name('role.switch');

    // Door to Door (Field Operative)
    Route::get('/field', [FieldOperativeController::class, 'index'])->name('field.index');
    Route::get('/field/nearby', [FieldOperativeController::class, 'nearbyAddresses'])->name('field.nearby');
    Route::get('/field/search-addresses', [FieldOperativeController::class, 'searchAddresses'])->name('field.search-addresses');
    Route::get('/field/building/{address}', [FieldOperativeController::class, 'buildingVoters'])->name('field.building');
    Route::post('/field/interaction/{voter}', [FieldOperativeController::class, 'voterInteraction'])->name('field.interaction');
    Route::get('/field/interaction/{voter}', [FieldOperativeController::class, 'getInteraction'])->name('field.interaction.get');

    // Call Center (Phone Operative)
    Route::get('/callcenter', [CallCenterController::class, 'index'])->name('callcenter.index');
    Route::post('/callcenter/interaction/{voter}', [CallCenterController::class, 'voterInteraction'])->name('callcenter.interaction');
    Route::get('/callcenter/interaction/{voter}', [CallCenterController::class, 'getInteraction'])->name('callcenter.interaction.get');
    Route::post('/callcenter/call-log/{voter}', [CallCenterController::class, 'logCall'])->name('callcenter.call-log');
    Route::get('/callcenter/call-history/{voter}', [CallCenterController::class, 'callHistory'])->name('callcenter.call-history');
    Route::post('/callcenter/callback/{callLog}/dismiss', [CallCenterController::class, 'dismissCallback'])->name('callcenter.callback.dismiss');

    // Admin
    Route::get('/admin/users', [AdminController::class, 'users'])->name('admin.users');
    Route::post('/admin/users/{user}/roles', [AdminController::class, 'updateRoles'])->name('admin.users.roles');
    Route::get('/admin/whitelist', [AdminController::class, 'whitelist'])->name('admin.whitelist');
    Route::post('/admin/whitelist', [AdminController::class, 'addWhitelist'])->name('admin.whitelist.add');
    Route::put('/admin/whitelist/{authorizedUser}', [AdminController::class, 'updateWhitelist'])->name('admin.whitelist.update');
    Route::delete('/admin/whitelist/{authorizedUser}', [AdminController::class, 'removeWhitelist'])->name('admin.whitelist.remove');

    // Voting Day Observer
    Route::get('/observer', [ObserverController::class, 'index'])->name('observer.index');
    Route::post('/observer/vote/{voter}', [ObserverController::class, 'markVoted'])->name('observer.vote');
    Route::get('/observer/tally/{box}', [ObserverController::class, 'tally'])->name('observer.tally');
});
