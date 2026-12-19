<?php

use App\Http\Controllers\Chambers\ChamberController;
use App\Http\Controllers\Chambers\HolidayController;
use App\Http\Controllers\Chambers\LeaveController;
use App\Http\Controllers\Chambers\ScheduleController;
use App\Http\Controllers\Doctors\ProfileController as DoctorProfileController;
use App\Http\Controllers\Doctors\VerificationController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\SessionsController;
use App\Http\Controllers\Workspaces\InvitationController;
use App\Http\Controllers\Workspaces\MemberController;
use App\Http\Controllers\Workspaces\PracticeSettingsController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant:optional'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified', 'tenant:optional'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');

    Route::get('settings/sessions', [SessionsController::class, 'index'])
        ->middleware(RequirePassword::class)
        ->name('sessions.index');
    Route::delete('settings/sessions/others', [SessionsController::class, 'destroyOthers'])
        ->middleware('throttle:6,1')
        ->name('sessions.destroy-others');
    Route::delete('settings/sessions/{session}', [SessionsController::class, 'destroy'])
        ->where('session', '[a-f0-9]{32}')
        ->middleware('throttle:6,1')
        ->name('sessions.destroy');
});

// Staff and practice settings act on the current workspace, so it must be resolved.
Route::middleware(['auth', 'verified', 'tenant'])->group(function () {
    Route::middleware('perm:member:manage')->group(function () {
        Route::get('settings/staff', [MemberController::class, 'index'])->name('staff.index');
        Route::patch('settings/staff/members/{member}', [MemberController::class, 'update'])->whereUuid('member')->name('members.update');
        Route::delete('settings/staff/members/{member}', [MemberController::class, 'destroy'])->whereUuid('member')->name('members.destroy');

        Route::post('settings/staff/invitations', [InvitationController::class, 'store'])->name('invitations.store');
        Route::post('settings/staff/invitations/{invitation}/resend', [InvitationController::class, 'resend'])->whereUuid('invitation')->name('invitations.resend');
        Route::delete('settings/staff/invitations/{invitation}', [InvitationController::class, 'destroy'])->whereUuid('invitation')->name('invitations.destroy');
    });

    // Every member sees the practice page (it holds "Leave practice"); only tenant:update renames.
    Route::get('settings/practice', [PracticeSettingsController::class, 'edit'])->middleware('perm:tenant:read')->name('practice.edit');
    Route::patch('settings/practice', [PracticeSettingsController::class, 'update'])->middleware('perm:tenant:update')->name('practice.update');

    // The practice's own doctor only (checked in the controllers). Route names avoid "verification.*",
    // which RequireStaffMfa exempts for email verification. Each throttle names its own prefix: an
    // unprefixed throttle is keyed by user alone, so all of them would share one counter.
    Route::get('settings/doctor-profile', [DoctorProfileController::class, 'edit'])->name('doctor-profile.edit');
    Route::patch('settings/doctor-profile', [DoctorProfileController::class, 'update'])->name('doctor-profile.update');
    Route::post('settings/doctor-profile/photo', [DoctorProfileController::class, 'updatePhoto'])->middleware('throttle:10,1,doctor-images')->name('doctor-profile.photo');
    Route::post('settings/doctor-profile/signature', [DoctorProfileController::class, 'updateSignature'])->middleware('throttle:10,1,doctor-images')->name('doctor-profile.signature');

    Route::get('settings/verification', [VerificationController::class, 'show'])->name('doctor-verification.show');
    Route::post('settings/verification/documents/{slot}', [VerificationController::class, 'upload'])->middleware('throttle:20,1,doctor-documents')->name('doctor-verification.upload');
    Route::post('settings/verification/submit', [VerificationController::class, 'submit'])->middleware('throttle:6,1,doctor-verification')->name('doctor-verification.submit');
    Route::post('settings/verification/withdraw', [VerificationController::class, 'withdraw'])->middleware('throttle:6,1,doctor-verification')->name('doctor-verification.withdraw');

    // Chambers, schedules, holidays and leave (F5). Ids are resolved in the controllers, after the tenant context exists.
    Route::middleware('perm:chamber:read')->group(function () {
        Route::get('settings/chambers', [ChamberController::class, 'index'])->name('chambers.index');
        Route::get('settings/chambers/{chamber}', [ChamberController::class, 'show'])->whereUuid('chamber')->name('chambers.show');
        Route::get('settings/leave', [LeaveController::class, 'index'])->name('leave.index');
    });

    Route::middleware(['perm:chamber:manage', 'throttle:30,1,chambers'])->group(function () {
        Route::post('settings/chambers', [ChamberController::class, 'store'])->name('chambers.store');
        Route::patch('settings/chambers/{chamber}', [ChamberController::class, 'update'])->whereUuid('chamber')->name('chambers.update');
        Route::post('settings/chambers/{chamber}/archive', [ChamberController::class, 'archive'])->whereUuid('chamber')->name('chambers.archive');
        Route::post('settings/chambers/{chamber}/restore', [ChamberController::class, 'restore'])->whereUuid('chamber')->name('chambers.restore');
        Route::post('settings/chambers/{chamber}/holidays', [HolidayController::class, 'store'])->whereUuid('chamber')->name('chambers.holidays.store');
        Route::delete('settings/holidays/{holiday}', [HolidayController::class, 'destroy'])->whereUuid('holiday')->name('holidays.destroy');
    });

    Route::middleware(['perm:schedule:manage', 'throttle:30,1,schedules'])->group(function () {
        Route::post('settings/chambers/{chamber}/schedules', [ScheduleController::class, 'store'])->whereUuid('chamber')->name('chambers.schedules.store');
        Route::patch('settings/schedules/{schedule}', [ScheduleController::class, 'update'])->whereUuid('schedule')->name('schedules.update');
        Route::delete('settings/schedules/{schedule}', [ScheduleController::class, 'destroy'])->whereUuid('schedule')->name('schedules.destroy');
        Route::post('settings/leave', [LeaveController::class, 'store'])->name('leave.store');
        Route::delete('settings/leave/{leave}', [LeaveController::class, 'destroy'])->whereUuid('leave')->name('leave.destroy');
    });
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
