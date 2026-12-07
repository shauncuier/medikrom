<?php

use App\Http\Controllers\CurrentWorkspaceController;
use App\Http\Controllers\Files\ServeFileController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'welcome')->name('home');

// Local component sheet; never registered outside local, testing and e2e.
if (app()->environment(['local', 'testing', 'e2e'])) {
    Route::get('dev/components', fn () => Inertia::render('dev/components', [
        'strings' => trans('dev'),
    ]))->name('dev.components');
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

// The signed middleware is listed before auth, so a tampered or expired link is refused before the
// session is consulted; the controller then authorizes the file itself.
Route::get('files/{file}', ServeFileController::class)
    ->middleware(['signed', 'auth'])
    ->name('files.show');

require __DIR__.'/settings.php';
