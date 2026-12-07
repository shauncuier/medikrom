<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Auth\Models\UserRole;
use App\Domain\Auth\PlatformRole;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Files\FileAsset;
use App\Domain\Files\FilePurpose;
use App\Domain\Files\Files;
use App\Domain\Tenancy\Tenancy;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\Uploads;

beforeEach(function () {
    Storage::fake('private');
});

function verificationFileOf(DoctorProfile $doctor): FileAsset
{
    return Files::store(Uploads::pdf(), FilePurpose::DoctorVerification, $doctor);
}

function viewAudits(): int
{
    return AuditLog::query()->forAction(AuditAction::FileViewed)->count();
}

it('serves the owner their verification file inline with safe headers', function () {
    $doctor = DoctorProfile::factory()->create();
    $file = verificationFileOf($doctor);

    $response = $this->actingAs($doctor->user)->get(Files::temporaryUrl($file));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline; filename="doctor_verification.pdf"')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Security-Policy', "sandbox; default-src 'none'");

    expect($response->headers->getCacheControlDirective('no-store'))->toBeTrue()
        ->and($response->headers->getCacheControlDirective('private'))->toBeTrue()
        ->and($response->headers->getCacheControlDirective('public'))->toBeNull()
        ->and($response->streamedContent())->toBe(Storage::disk('private')->get($file->path));
});

it('audits every view of a verification file', function () {
    $doctor = DoctorProfile::factory()->create();
    $file = verificationFileOf($doctor);
    $url = Files::temporaryUrl($file);

    $this->actingAs($doctor->user)->get($url)->assertOk();
    $this->actingAs($doctor->user)->get($url)->assertOk();

    $audit = AuditLog::query()->forAction(AuditAction::FileViewed)->first();

    expect(viewAudits())->toBe(2)
        ->and($audit->entity_id)->toBe($file->id)
        ->and($audit->actor_user_id)->toBe($doctor->user_id)
        ->and($audit->metadata)->toBe(['purpose' => 'doctor_verification']);
});

it('refuses another doctor holding a valid link', function () {
    $file = verificationFileOf(DoctorProfile::factory()->create());
    $other = DoctorProfile::factory()->create();

    $this->actingAs($other->user)->get(Files::temporaryUrl($file))->assertForbidden();

    expect(viewAudits())->toBe(0);
});

it('refuses a super admin outside system mode', function () {
    $file = verificationFileOf(DoctorProfile::factory()->create());
    $admin = User::factory()->create();
    UserRole::factory()->for($admin)->role(PlatformRole::SuperAdmin)->create();

    $this->actingAs($admin)->get(Files::temporaryUrl($file))->assertForbidden();
});

it('lets a super admin read verification files only inside Tenancy::system()', function () {
    $file = verificationFileOf(DoctorProfile::factory()->create());
    $admin = User::factory()->create();
    UserRole::factory()->for($admin)->role(PlatformRole::SuperAdmin)->create();
    $member = User::factory()->create();

    expect(Gate::forUser($admin)->allows('view', $file))->toBeFalse()
        ->and(Tenancy::system(fn () => Gate::forUser($admin)->allows('view', $file)))->toBeTrue()
        ->and(Tenancy::system(fn () => Gate::forUser($member)->allows('view', $file)))->toBeFalse();
});

it('does not let practice staff read the doctor verification file', function () {
    $doctor = DoctorProfile::factory()->create();
    $staff = User::factory()->create();
    joinPracticeOf($doctor, $staff);

    $this->actingAs($staff)->get(Files::temporaryUrl(verificationFileOf($doctor)))->assertForbidden();
});

it('lets practice members read the signature and photo, but not outsiders', function (FilePurpose $purpose) {
    $doctor = DoctorProfile::factory()->create();
    $staff = User::factory()->create();
    joinPracticeOf($doctor, $staff);
    $outsider = joinPractice(User::factory()->create(), PracticeRole::Owner)->user;
    $url = Files::temporaryUrl(Files::store(Uploads::png(), $purpose, $doctor));

    $this->actingAs($staff)->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->actingAs($doctor->user)->get($url)->assertOk();
    $this->actingAs($outsider)->get($url)->assertForbidden();

    expect(viewAudits())->toBe(0);
})->with([FilePurpose::DoctorSignature, FilePurpose::DoctorPhoto]);

it('refuses an expired link even for the owner', function () {
    $doctor = DoctorProfile::factory()->create();
    $url = Files::temporaryUrl(verificationFileOf($doctor), minutes: 5);

    $this->travel(6)->minutes();

    $this->actingAs($doctor->user)->get($url)->assertForbidden();
});

it('refuses a tampered or unsigned link', function () {
    $doctor = DoctorProfile::factory()->create();
    $file = verificationFileOf($doctor);
    $other = verificationFileOf($doctor);

    $this->actingAs($doctor->user)->get(route('files.show', $file))->assertForbidden();
    $this->actingAs($doctor->user)
        ->get(str_replace($file->id, $other->id, Files::temporaryUrl($file)))
        ->assertForbidden();
});

it('sends guests to log in', function () {
    $this->get(Files::temporaryUrl(verificationFileOf(DoctorProfile::factory()->create())))
        ->assertRedirect(route('login'));
});

it('returns 404 for a soft-deleted file', function () {
    $doctor = DoctorProfile::factory()->create();
    $file = verificationFileOf($doctor);
    $url = Files::temporaryUrl($file);

    $file->delete();

    expect(FileAsset::withTrashed()->find($file->id))->not->toBeNull()
        ->and(Storage::disk('private')->exists($file->path))->toBeTrue();

    $this->actingAs($doctor->user)->get($url)->assertNotFound();
});

it('returns 404 when the bytes are missing from the disk', function () {
    $doctor = DoctorProfile::factory()->create();
    $file = verificationFileOf($doctor);
    Storage::disk('private')->delete($file->path);

    $this->actingAs($doctor->user)->get(Files::temporaryUrl($file))->assertNotFound();
});

function joinPracticeOf(DoctorProfile $doctor, User $user): void
{
    $doctor->members()->create(['user_id' => $user->id, 'role' => PracticeRole::Receptionist]);
}
