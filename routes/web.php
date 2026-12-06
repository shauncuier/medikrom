<?php

use App\Http\Controllers\CurrentWorkspaceController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::put('locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware(['auth', 'verified', 'tenant:optional'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::get('workspaces', [WorkspaceController::class, 'index'])->name('workspaces.index');
    Route::post('workspaces/current', [CurrentWorkspaceController::class, 'store'])->name('workspaces.current.store');
});

require __DIR__.'/settings.php';
