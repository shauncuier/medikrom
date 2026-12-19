<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\VerificationRequest;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Doctors\Verification\VerificationRequestStatus;
use App\Domain\Doctors\VerificationStatus;
use App\Domain\Files\FileAsset;
use App\Domain\Files\FilePurpose;
use App\Domain\Files\Files;
use App\Domain\Notifications\Notifications\VerificationSubmitted;
use App\Domain\Tenancy\Tenancy;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Fixtures\Uploads;

beforeEach(function () {
    Storage::fake('private');
});

function uploadSlot(DoctorProfile $profile, string $slot, mixed $file = null): TestResponse
{
    return test()->actingAs($profile->user)->post(route('doctor-verification.upload', $slot), [Files::FIELD => $file ?? Uploads::jpeg()]);
}

function uploadRequiredSlots(DoctorProfile $profile): void
{
    foreach (['bmdc_certificate', 'nid_front', 'nid_back'] as $slot) {
        uploadSlot($profile, $slot)->assertSessionHasNoErrors();
    }
}

function draftOf(DoctorProfile $profile): VerificationRequest
{
    return $profile->verificationRequests()->where('status', VerificationRequestStatus::Draft)->sole();
}

function verificationAudits(AuditAction $action): int
{
    return Tenancy::system(fn () => AuditLog::query()->forAction($action)->count());
}

it('shows an empty verification page with the four slots', function () {
    $profile = registeredDoctor();

    $this->actingAs($profile->user)->get(route('doctor-verification.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('settings/verification')
            ->where('status', 'not_submitted')
            ->where('editable', true)
            ->where('bmdcNumber', null)
            ->where('slots.0', ['slot' => 'bmdc_certificate', 'required' => true, 'file' => null])
            ->where('slots.3.slot', 'specialist_degree')
            ->where('slots.3.required', false));
});

it('stores each document privately in a draft, outside any workspace', function () {
    $profile = registeredDoctor();

    uploadSlot($profile, 'bmdc_certificate', Uploads::pdf())->assertSessionHasNoErrors();
    uploadSlot($profile, 'nid_front')->assertSessionHasNoErrors();

    $draft = draftOf($profile);
    $file = FileAsset::query()->findOrFail($draft->documents['bmdc_certificate']);

    expect(array_keys($draft->documents))->toBe(['bmdc_certificate', 'nid_front'])
        ->and($file->purpose)->toBe(FilePurpose::DoctorVerification)
        ->and($file->owner_id)->toBe($profile->id)
        ->and($file->workspace())->toBeNull();

    $this->actingAs($profile->user)->get(route('doctor-verification.show'))
        ->assertInertia(fn ($page) => $page->where('slots.0.file.isImage', false)->where('slots.1.file.isImage', true)->where('slots.2.file', null));
});

it('replaces a document in the same slot before submitting', function () {
    $profile = registeredDoctor();

    uploadSlot($profile, 'nid_front');
    $first = draftOf($profile)->documents['nid_front'];
    uploadSlot($profile, 'nid_front');

    expect(draftOf($profile)->documents['nid_front'])->not->toBe($first)
        ->and(VerificationRequest::query()->count())->toBe(1);
});

it('rejects a disguised file and an unknown slot', function () {
    $profile = registeredDoctor();

    uploadSlot($profile, 'nid_front', Uploads::renamedExe())->assertSessionHasErrors(Files::FIELD);
    uploadSlot($profile, 'passport')->assertNotFound();

    expect(VerificationRequest::query()->count())->toBe(0);
});

it('refuses to submit until the certificate and both NID sides are in', function () {
    $profile = registeredDoctor();
    uploadSlot($profile, 'bmdc_certificate');
    uploadSlot($profile, 'nid_front');

    $this->actingAs($profile->user)->post(route('doctor-verification.submit'))
        ->assertSessionHasErrors(['verification' => __('app.verification.missing_documents')]);

    expect($profile->fresh()->verification_status)->toBe(VerificationStatus::NotSubmitted);
});

it('refuses to submit without a BMDC number', function () {
    $profile = registeredDoctor();
    uploadRequiredSlots($profile);
    $profile->forceFill(['bmdc_number' => null, 'bmdc_key' => null])->save();

    $this->actingAs($profile->user)->post(route('doctor-verification.submit'))
        ->assertSessionHasErrors(['verification' => __('app.verification.bmdc_required')]);
});

it('submits for review, notifies super admins in-app and audits without document details', function () {
    Notification::fake();
    $admin = superAdmin();
    $profile = registeredDoctor();
    uploadRequiredSlots($profile);

    $this->actingAs($profile->user)->post(route('doctor-verification.submit'))->assertSessionHasNoErrors();

    $request = $profile->verificationRequests()->sole();
    $audit = Tenancy::system(fn () => AuditLog::query()->forAction(AuditAction::DoctorVerificationSubmitted)->sole());

    expect($profile->fresh()->verification_status)->toBe(VerificationStatus::UnderReview)
        ->and($request->status)->toBe(VerificationRequestStatus::Submitted)
        ->and($request->submitted_at)->not->toBeNull()
        ->and($audit->entity_id)->toBe($request->id)
        ->and($audit->metadata)->toBe(['documents' => 3]);

    Notification::assertSentTo($admin, VerificationSubmitted::class, fn ($notification, array $channels) => $channels === ['database']);
    Notification::assertNotSentTo($profile->user, VerificationSubmitted::class);

    $this->actingAs($profile->user)->get(route('doctor-verification.show'))
        ->assertInertia(fn ($page) => $page->where('status', 'under_review')->where('editable', false)->whereType('submittedAt', 'string'));
});

it('keeps documents read-only while under review', function () {
    $profile = registeredDoctor();
    uploadRequiredSlots($profile);
    $this->actingAs($profile->user)->post(route('doctor-verification.submit'));
    $before = $profile->verificationRequests()->sole()->documents;

    uploadSlot($profile, 'nid_front')->assertSessionHasErrors([Files::FIELD => __('app.verification.locked')]);
    $this->actingAs($profile->user)->post(route('doctor-verification.submit'))->assertSessionHasErrors('verification');

    expect($profile->verificationRequests()->sole()->documents)->toBe($before);
});

it('lets the doctor withdraw a submission and edit again', function () {
    $profile = registeredDoctor();
    uploadRequiredSlots($profile);
    $this->actingAs($profile->user)->post(route('doctor-verification.submit'));

    $this->actingAs($profile->user)->post(route('doctor-verification.withdraw'))->assertSessionHasNoErrors();

    expect($profile->fresh()->verification_status)->toBe(VerificationStatus::NotSubmitted)
        ->and(draftOf($profile)->submitted_at)->toBeNull()
        ->and(verificationAudits(AuditAction::DoctorVerificationWithdrawn))->toBe(1);

    uploadSlot($profile, 'nid_back')->assertSessionHasNoErrors();
    $this->actingAs($profile->user)->post(route('doctor-verification.withdraw'))
        ->assertSessionHasErrors(['verification' => __('app.verification.not_under_review')]);
});

it('shows the admin note after "needs changes" and starts the next draft from the reviewed documents', function () {
    $profile = registeredDoctor();
    uploadRequiredSlots($profile);
    $this->actingAs($profile->user)->post(route('doctor-verification.submit'));
    $reviewed = $profile->verificationRequests()->sole();
    $reviewed->forceFill(['status' => VerificationRequestStatus::NeedsChanges, 'note' => 'The NID back photo is blurry.', 'reviewed_at' => now()])->save();
    $profile->forceFill(['verification_status' => VerificationStatus::NeedsChanges])->save();

    $this->actingAs($profile->user)->get(route('doctor-verification.show'))
        ->assertInertia(fn ($page) => $page->where('status', 'needs_changes')
            ->where('note', 'The NID back photo is blurry.')
            ->where('editable', true)
            ->whereType('slots.2.file.url', 'string'));

    uploadSlot($profile, 'nid_back')->assertSessionHasNoErrors();
    $draft = draftOf($profile);

    expect($draft->id)->not->toBe($reviewed->id)
        ->and($draft->documents['bmdc_certificate'])->toBe($reviewed->documents['bmdc_certificate'])
        ->and($draft->documents['nid_back'])->not->toBe($reviewed->documents['nid_back'])
        ->and($reviewed->fresh()->documents)->toBe($reviewed->documents);

    $this->actingAs($profile->user)->post(route('doctor-verification.submit'))->assertSessionHasNoErrors();
    expect($profile->fresh()->verification_status)->toBe(VerificationStatus::UnderReview);
});

it('shows a verified doctor their BMDC number', function () {
    $doctor = User::factory()->withPhone()->create();
    $profile = registeredDoctor($doctor);
    $profile->forceFill(['verification_status' => VerificationStatus::Verified, 'verified_at' => now()])->save();

    $this->actingAs($doctor)->get(route('doctor-verification.show'))
        ->assertInertia(fn ($page) => $page->where('status', 'verified')->where('bmdcNumber', $profile->bmdc_number)->where('editable', false));

    uploadSlot($profile, 'nid_front')->assertSessionHasErrors(Files::FIELD);
});

it('keeps verification to the practice doctor', function () {
    $profile = registeredDoctor();
    uploadSlot($profile, 'nid_front');
    $assistant = User::factory()->withPhone()->create();
    joinPracticeAs($profile, $assistant, PracticeRole::Receptionist);
    $file = FileAsset::query()->findOrFail(draftOf($profile)->documents['nid_front']);

    $this->actingAs($assistant)->get(route('doctor-verification.show'))->assertForbidden();
    $this->actingAs($assistant)->post(route('doctor-verification.upload', 'nid_front'), [Files::FIELD => Uploads::jpeg()])->assertForbidden();
    $this->actingAs($assistant)->post(route('doctor-verification.submit'))->assertForbidden();
    $this->actingAs($assistant)->get(Files::temporaryUrl($file))->assertForbidden();
    $this->actingAs($profile->user)->get(Files::temporaryUrl($file))->assertOk();
});
