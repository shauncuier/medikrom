<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\Specialization;
use App\Domain\Doctors\Models\VerificationRequest;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Doctors\Verification\VerificationRequestStatus;
use App\Domain\Doctors\VerificationStatus;
use App\Domain\Files\FilePurpose;
use App\Domain\Files\Files;
use App\Domain\Organizations\OrganizationRole;
use App\Domain\Tenancy\Tenancy;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Fixtures\Uploads;

beforeEach(function () {
    Storage::fake('private');
});

/** @return array<string, mixed> */
function profileForm(DoctorProfile $profile, array $overrides = []): array
{
    return [
        'name_en' => 'Dr. Karim Uddin',
        'name_bn' => 'ডা. করিম উদ্দিন',
        'bmdc_number' => (string) $profile->bmdc_number,
        'specialty' => null,
        'specializations' => [],
        'qualifications' => '',
        'bio_en' => null,
        'bio_bn' => null,
        'languages' => [],
        ...$overrides,
    ];
}

function auditsFor(AuditAction $action): int
{
    return Tenancy::system(fn () => AuditLog::query()->forAction($action)->count());
}

it('shows the doctor their profile with the specialty list', function () {
    $profile = registeredDoctor();

    $this->actingAs($profile->user)->get(route('doctor-profile.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('settings/doctor-profile')
            ->where('profile.bmdc_number', $profile->bmdc_number)
            ->where('bmdcLocked', false)
            ->where('isPracticeDoctor', true)
            ->has('specializationOptions', Specialization::query()->count()));
});

it('saves the profile, keeping qualification lines and the offered language order', function () {
    $profile = registeredDoctor();
    $cardiology = Specialization::query()->where('slug', 'cardiology')->sole();
    $medicine = Specialization::query()->where('slug', 'medicine')->sole();

    $this->actingAs($profile->user)->patch(route('doctor-profile.update'), profileForm($profile, [
        'specialty' => '  Interventional   cardiology ',
        'specializations' => [$cardiology->id, $medicine->id],
        'qualifications' => "MBBS (DU)\n\n  FCPS   (Medicine) \r\nMD (Cardiology)",
        'bio_en' => 'Twenty years in Dhaka.',
        'languages' => ['en', 'bn'],
    ]))->assertSessionHasNoErrors()->assertRedirect();

    $profile->refresh();

    expect($profile->display_name)->toBe('Dr. Karim Uddin')
        ->and($profile->name_bn)->toBe('ডা. করিম উদ্দিন')
        ->and($profile->specialty)->toBe('Interventional cardiology')
        ->and($profile->qualifications)->toBe(['MBBS (DU)', 'FCPS (Medicine)', 'MD (Cardiology)'])
        ->and($profile->bio_en)->toBe('Twenty years in Dhaka.')
        ->and($profile->languages)->toBe(['bn', 'en'])
        ->and($profile->specializations()->pluck('slug')->all())->toBe(['medicine', 'cardiology']);
});

it('validates the profile', function (array $overrides, string $field) {
    $profile = registeredDoctor();

    $this->actingAs($profile->user)->patch(route('doctor-profile.update'), profileForm($profile, $overrides))
        ->assertSessionHasErrors($field);
})->with([
    'missing name' => [['name_en' => ''], 'name_en'],
    'web address in name' => [['name_en' => 'Dr. Karim www.example.com'], 'name_en'],
    'malformed BMDC number' => [['bmdc_number' => '###'], 'bmdc_number'],
    'unknown specialty' => [['specializations' => ['00000000-0000-0000-0000-000000000000']], 'specializations.0'],
    'too many specialties' => [['specializations' => array_fill(0, 6, 'x')], 'specializations'],
    'too many qualifications' => [['qualifications' => implode("\n", range(1, 11))], 'qualifications'],
    'overlong qualification' => [['qualifications' => str_repeat('a', 151)], 'qualifications'],
    'overlong bio' => [['bio_bn' => str_repeat('অ', 501)], 'bio_bn'],
    'unknown language' => [['languages' => ['fr']], 'languages.0'],
]);

it('keeps the profile to the practice doctor', function () {
    $profile = registeredDoctor();
    $assistant = User::factory()->withPhone()->create();
    joinPracticeAs($profile, $assistant, PracticeRole::Receptionist);
    $coOwner = User::factory()->withPhone()->create();
    joinPracticeAs($profile, $coOwner, PracticeRole::Owner);

    foreach ([$assistant, $coOwner] as $member) {
        $this->actingAs($member)->get(route('doctor-profile.edit'))->assertForbidden();
        $this->actingAs($member)->patch(route('doctor-profile.update'), profileForm($profile, ['name_en' => 'Mallory']))->assertForbidden();
        $this->actingAs($member)->get(route('practice.edit'))->assertInertia(fn ($page) => $page->where('isPracticeDoctor', false));
    }

    expect($profile->fresh()->display_name)->not->toBe('Mallory');
});

it('is not offered in organization workspaces or to guests', function () {
    $user = User::factory()->create();
    joinOrganization($user, OrganizationRole::Owner);

    $this->actingAs($user)->get(route('doctor-profile.edit'))->assertNotFound();
    auth()->logout();
    $this->get(route('doctor-profile.edit'))->assertRedirect(route('login'));
});

it('refuses a BMDC number another doctor registered, auditing the attempt without the number', function () {
    $other = DoctorProfile::factory()->registered('A-55555')->create();
    $profile = registeredDoctor();

    $this->actingAs($profile->user)->patch(route('doctor-profile.update'), profileForm($profile, ['bmdc_number' => 'a 055555']))
        ->assertSessionHasErrors(['bmdc_number' => __('app.doctor_profile.bmdc_taken')]);

    $audit = Tenancy::system(fn () => AuditLog::query()->forAction(AuditAction::SecurityBmdcDuplicate)->sole());

    expect($profile->fresh()->bmdc_key)->not->toBe('A55555')
        ->and($audit->entity_id)->toBe($other->id)
        ->and(json_encode($audit->metadata))->not->toContain('55555');
});

it('locks the BMDC number once verified but accepts the same number written differently', function () {
    $doctor = User::factory()->withPhone()->create();
    $profile = registeredDoctor($doctor);
    $profile->forceFill(['bmdc_number' => 'A-12345', 'bmdc_key' => 'A12345', 'verification_status' => VerificationStatus::Verified, 'verified_at' => now()])->save();

    $this->actingAs($doctor)->get(route('doctor-profile.edit'))->assertInertia(fn ($page) => $page->where('bmdcLocked', true));

    $this->actingAs($doctor)->patch(route('doctor-profile.update'), profileForm($profile, ['bmdc_number' => 'A-99999']))
        ->assertSessionHasErrors(['bmdc_number' => __('app.doctor_profile.bmdc_locked_error')]);
    $this->actingAs($doctor)->patch(route('doctor-profile.update'), profileForm($profile, ['bmdc_number' => 'a 012345', 'bio_en' => 'Hello']))
        ->assertSessionHasNoErrors();

    $profile->refresh();

    expect($profile->bmdc_number)->toBe('A-12345')
        ->and($profile->bio_en)->toBe('Hello')
        ->and($profile->isVerified())->toBeTrue()
        ->and(auditsFor(AuditAction::DoctorBmdcChanged))->toBe(0);
});

it('sends a submitted verification back to draft when the BMDC number changes', function () {
    $profile = registeredDoctor();
    $profile->forceFill(['verification_status' => VerificationStatus::UnderReview])->save();
    $request = VerificationRequest::create([
        'doctor_profile_id' => $profile->id,
        'status' => VerificationRequestStatus::Submitted,
        'documents' => ['bmdc_certificate' => (string) Str::uuid()],
        'submitted_at' => now(),
    ]);

    $this->actingAs($profile->user)->patch(route('doctor-profile.update'), profileForm($profile, ['bmdc_number' => 'B-24680']))
        ->assertSessionHasNoErrors();

    $reset = Tenancy::system(fn () => AuditLog::query()->forAction(AuditAction::DoctorVerificationReset)->sole());

    expect($profile->fresh()->verification_status)->toBe(VerificationStatus::NotSubmitted)
        ->and($profile->fresh()->bmdc_number)->toBe('B-24680')
        ->and($request->fresh()->status)->toBe(VerificationRequestStatus::Draft)
        ->and($request->fresh()->submitted_at)->toBeNull()
        ->and(auditsFor(AuditAction::DoctorBmdcChanged))->toBe(1)
        ->and($reset->metadata)->toBe(['reason' => 'bmdc_changed', 'from' => 'under_review'])
        ->and($reset->practice_doctor_id)->toBe($profile->id);
});

it('stores the photo and signature in the practice workspace', function () {
    $profile = registeredDoctor();

    $this->actingAs($profile->user)->post(route('doctor-profile.photo'), [Files::FIELD => Uploads::jpeg()])->assertSessionHasNoErrors();
    $this->actingAs($profile->user)->post(route('doctor-profile.signature'), [Files::FIELD => Uploads::png()])->assertSessionHasNoErrors();

    $profile->refresh()->load('photo', 'signature');

    expect($profile->photo->purpose)->toBe(FilePurpose::DoctorPhoto)
        ->and($profile->photo->practice_doctor_id)->toBe($profile->id)
        ->and($profile->signature->purpose)->toBe(FilePurpose::DoctorSignature)
        ->and($profile->signature->owner_id)->toBe($profile->id);

    $this->actingAs($profile->user)->get(route('doctor-profile.edit'))
        ->assertInertia(fn ($page) => $page->whereType('profile.photo_url', 'string')->whereType('profile.signature_url', 'string'));
});

it('rejects a signature that is not a PNG or JPG', function () {
    $profile = registeredDoctor();

    $this->actingAs($profile->user)->post(route('doctor-profile.signature'), [Files::FIELD => Uploads::pdf()])
        ->assertSessionHasErrors(Files::FIELD);

    expect($profile->fresh()->signature_file_id)->toBeNull();
});
