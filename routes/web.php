<?php

use App\Http\Controllers\Admin\VerificationReviewController;
use App\Http\Controllers\Auth\PhonePasswordResetController;
use App\Http\Controllers\Auth\VerifyPhoneController;
use App\Http\Controllers\CurrentWorkspaceController;
use App\Http\Controllers\Dev\SmsOutboxController;
use App\Http\Controllers\Files\ServeFileController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReadAllNotificationsController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\Workspaces\AcceptInvitationController;
use App\Http\Controllers\Workspaces\MemberController;
use App\Http\Controllers\Workspaces\OnboardingController;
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

// Onboarding (F1 steps 4–5): no workspace yet, so no tenant context.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('onboarding/doctor', [OnboardingController::class, 'showDoctor'])->name('onboarding.doctor.show');
    Route::post('onboarding/doctor/details', [OnboardingController::class, 'storeDetails'])->name('onboarding.doctor.details');
    Route::post('onboarding/doctor', [OnboardingController::class, 'storeDoctor'])->middleware('throttle:10,1')->name('onboarding.doctor.store');
    Route::get('onboarding/assistant', [OnboardingController::class, 'assistant'])->name('onboarding.assistant');
});

// Invitation links (F3). Opening one is open to anyone holding the token and throttled per IP
// against guessing; joining needs a verified account and is an explicit POST. No tenant
// middleware: the visitor is not a member of the inviting workspace yet.
Route::get('invitations/{token}', [AcceptInvitationController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('invitations.show');
Route::post('invitations/{token}', [AcceptInvitationController::class, 'store'])
    ->middleware(['auth', 'verified', 'throttle:10,1'])
    ->name('invitations.accept');

Route::post('workspace/leave', [MemberController::class, 'leave'])
    ->middleware(['auth', 'verified', 'tenant'])
    ->name('workspace.leave');

// Switching checks the memberships itself; an old or revoked X-Tenant must not block it.
Route::post('workspaces/current', [CurrentWorkspaceController::class, 'store'])
    ->middleware(['auth', 'verified'])
    ->name('workspaces.current.store');

// The signed middleware is listed before auth, so a tampered or expired link is refused before the
// session is consulted; the controller then authorizes the file itself.
Route::get('files/{file}', ServeFileController::class)
    ->middleware(['signed', 'auth'])
    ->name('files.show');

// Minimal verification review for super admins (404 for everyone else). Document links are signed;
// the signature is checked before auth, like files.show.
Route::middleware(['auth', 'verified', 'super-admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('verifications', [VerificationReviewController::class, 'index'])->name('verifications.index');
    Route::get('verifications/{verificationRequest}', [VerificationReviewController::class, 'show'])->whereUuid('verificationRequest')->name('verifications.show');
    Route::post('verifications/{verificationRequest}/approve', [VerificationReviewController::class, 'approve'])->whereUuid('verificationRequest')->name('verifications.approve');
    Route::post('verifications/{verificationRequest}/needs-changes', [VerificationReviewController::class, 'requestChanges'])->whereUuid('verificationRequest')->name('verifications.needs-changes');
});

Route::get('admin/verifications/{verificationRequest}/documents/{slot}', [VerificationReviewController::class, 'document'])
    ->whereUuid('verificationRequest')
    ->middleware(['signed', 'auth', 'verified', 'super-admin'])
    ->name('admin.verifications.document');

require __DIR__.'/settings.php';
