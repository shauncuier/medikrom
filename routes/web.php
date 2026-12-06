<?php

use App\Http\Controllers\CurrentWorkspaceController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

// Local component sheet; never registered outside local, testing and e2e.
if (app()->environment(['local', 'testing', 'e2e'])) {
    Route::inertia('dev/components', 'dev/components')->name('dev.components');
}

Route::put('locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware(['auth', 'verified', 'tenant:optional'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::get('workspaces', [WorkspaceController::class, 'index'])->name('workspaces.index');
});

// Switching checks the memberships itself; an old or revoked X-Tenant must not block it.
Route::post('workspaces/current', [CurrentWorkspaceController::class, 'store'])
    ->middleware(['auth', 'verified'])
    ->name('workspaces.current.store');

require __DIR__.'/settings.php';
