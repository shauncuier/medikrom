<?php

use App\Http\Controllers\Auth\PhonePasswordResetController;
use App\Http\Controllers\Auth\VerifyPhoneController;
use App\Http\Controllers\CurrentWorkspaceController;
use App\Http\Controllers\Dev\SmsOutboxController;
use App\Http\Controllers\Files\ServeFileController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReadAllNotificationsController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'welcome')->name('home');

// Local component sheet; never registered outside local, testing and e2e.
if (app()->environment(['local', 'testing', 'e2e'])) {
    Route::get('dev/components', fn () => Inertia::render('dev/components', [
        'strings' => trans('dev'),
    ]))->name('dev.components');

    // Latest SMS per number, only while SMS_DRIVER=outbox (e2e reads OTPs here).
    Route::get('dev/sms-outbox', SmsOutboxController::class)->name('dev.sms-outbox');
}

Route::middleware(['auth', 'throttle:20,1'])->group(function () {
    Route::get('verify-phone', [VerifyPhoneController::class, 'show'])->name('phone.verify.show');
    Route::post('verify-phone', [VerifyPhoneController::class, 'store'])->name('phone.verify.store');
    Route::post('verify-phone/resend', [VerifyPhoneController::class, 'resend'])->name('phone.verify.resend');
});

Route::middleware(['guest', 'throttle:20,1'])->group(function () {
    Route::post('password/phone', [PhonePasswordResetController::class, 'store'])->name('password.phone.send');
    Route::get('password/phone/reset', [PhonePasswordResetController::class, 'edit'])->name('password.phone.edit');
    Route::post('password/phone/reset', [PhonePasswordResetController::class, 'update'])->name('password.phone.update');
    Route::post('password/phone/resend', [PhonePasswordResetController::class, 'resend'])->name('password.phone.resend');
});

Route::put('locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware(['auth', 'verified', 'tenant:optional'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::get('workspaces', [WorkspaceController::class, 'index'])->name('workspaces.index');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('notifications/{notification}', [NotificationController::class, 'update'])->whereUuid('notification')->name('notifications.update');
    Route::post('notifications/read-all', [ReadAllNotificationsController::class, 'store'])->name('notifications.read-all.store');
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
