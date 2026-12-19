<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\VerificationRequest;
use App\Domain\Doctors\Verification\VerificationRequestStatus;
use App\Domain\Doctors\VerificationStatus;
use App\Domain\Files\Files;
use App\Domain\Notifications\Notifications\VerificationApproved;
use App\Domain\Notifications\Notifications\VerificationNeedsChanges;
use App\Domain\Notifications\Sms\FakeSmsGateway;
use App\Domain\Tenancy\Tenancy;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\Uploads;

beforeEach(function () {
    Storage::fake('private');
});

/** A doctor whose BMDC certificate and NID were uploaded and sent for review. */
function submittedRequest(?User $doctor = null): VerificationRequest
{
    $profile = registeredDoctor($doctor);

    foreach (['bmdc_certificate', 'nid_front', 'nid_back'] as $slot) {
        test()->actingAs($profile->user)->post(route('doctor-verification.upload', $slot), [Files::FIELD => Uploads::jpeg()])->assertSessionHasNoErrors();
    }

    test()->actingAs($profile->user)->post(route('doctor-verification.submit'))->assertSessionHasNoErrors();

    return $profile->verificationRequests()->sole();
}

function reviewAudit(AuditAction $action): AuditLog
{
    return Tenancy::system(fn () => AuditLog::query()->forAction($action)->sole());
}

it('answers 404 to anyone but super admins', function () {
    $request = submittedRequest();
    $doctor = $request->doctorProfile->user;

    $this->actingAs($doctor)->get(route('admin.verifications.index'))->assertNotFound();
    $this->actingAs($doctor)->get(route('admin.verifications.show', $request))->assertNotFound();
    $this->actingAs($doctor)->post(route('admin.verifications.approve', $request))->assertNotFound();
    $this->actingAs($doctor)->post(route('admin.verifications.needs-changes', $request), ['note' => 'Please re-upload.'])->assertNotFound();

    expect($request->fresh()->status)->toBe(VerificationRequestStatus::Submitted);

    auth()->logout();
    $this->get(route('admin.verifications.index'))->assertRedirect(route('login'));
});

it('lists submitted requests oldest first', function () {
    $this->travelTo(now()->subDay());
    $older = submittedRequest();
    $this->travelBack();
    $newer = submittedRequest();
    $draftOnly = registeredDoctor();
    $this->actingAs($draftOnly->user)->post(route('doctor-verification.upload', 'nid_front'), [Files::FIELD => Uploads::jpeg()]);

    $this->actingAs(superAdmin())->get(route('admin.verifications.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/verifications/index')
            ->has('requests', 2)
            ->where('requests.0.id', $older->id)
            ->where('requests.1.id', $newer->id)
            ->where('requests.0.bmdcNumber', $older->doctorProfile->bmdc_number));

    expect(reviewAuditCount(AuditAction::TenancySystem))->toBeGreaterThan(0);
});

function reviewAuditCount(AuditAction $action): int
{
    return Tenancy::system(fn () => AuditLog::query()->forAction($action)->count());
}

it('serves documents to the admin only through signed links, auditing each view', function () {
    $request = submittedRequest();
    $admin = superAdmin();

    $response = $this->actingAs($admin)->get(route('admin.verifications.show', $request))->assertOk();
    $link = $response->viewData('page')['props']['documents'][0]['file']['url'];

    $this->actingAs($admin)->get($link)->assertOk()->assertHeader('Cache-Control', 'no-store, private');

    $view = reviewAudit(AuditAction::FileViewed);
    expect($view->actor_user_id)->toBe($admin->id)
        ->and($view->entity_id)->toBe($request->documents['bmdc_certificate']);

    $unsigned = route('admin.verifications.document', ['verificationRequest' => $request->id, 'slot' => 'bmdc_certificate']);
    $this->actingAs($admin)->get($unsigned)->assertForbidden();
    $this->actingAs($request->doctorProfile->user)->get($link)->assertNotFound();
    $this->actingAs($admin)->get(Files::temporaryUrl(Tenancy::system(fn () => $request->documentFiles()->first())))->assertForbidden();
});

it('approves: the doctor is verified and gets an in-app note and a details-free Bangla SMS', function () {
    $sms = FakeSmsGateway::install();
    $doctor = User::factory()->withPhone()->create(['locale' => 'bn']);
    $request = submittedRequest($doctor);
    $admin = superAdmin();

    $this->actingAs($admin)->post(route('admin.verifications.approve', $request))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.verifications.index'));

    $profile = $request->doctorProfile->fresh();
    $audit = reviewAudit(AuditAction::DoctorVerificationApproved);

    expect($profile->isVerified())->toBeTrue()
        ->and($profile->verification_status)->toBe(VerificationStatus::Verified)
        ->and($request->fresh()->status)->toBe(VerificationRequestStatus::Approved)
        ->and($request->fresh()->reviewed_by)->toBe($admin->id)
        ->and($audit->actor_user_id)->toBe($admin->id)
        ->and($audit->practice_doctor_id)->toBe($profile->id)
        ->and($audit->metadata)->toBe([])
        ->and($doctor->notifications()->where('type', VerificationApproved::EVENT)->count())->toBe(1)
        ->and(array_map(fn ($message) => $message->body, $sms->sent()))->toBe(['আপনার মেডিক্রম প্রোফাইল যাচাই হয়েছে।']);
});

it('sends an email to an email-only doctor instead of an SMS', function () {
    Notification::fake();
    $request = submittedRequest(User::factory()->create());

    $this->actingAs(superAdmin())->post(route('admin.verifications.approve', $request));

    Notification::assertSentTo($request->doctorProfile->user, VerificationApproved::class, fn ($notification, array $channels) => $channels === ['database', 'mail']);
});

it('sends a request back with a note the doctor sees, keeping the note out of the audit', function () {
    Notification::fake();
    $request = submittedRequest();
    $admin = superAdmin();

    $this->actingAs($admin)->post(route('admin.verifications.needs-changes', $request), ['note' => 'short'])
        ->assertSessionHasErrors('note');
    expect($request->fresh()->status)->toBe(VerificationRequestStatus::Submitted);

    $this->actingAs($admin)->post(route('admin.verifications.needs-changes', $request), ['note' => '  The NID back photo is blurry.  '])
        ->assertSessionHasNoErrors();

    $profile = $request->doctorProfile->fresh();

    expect($profile->verification_status)->toBe(VerificationStatus::NeedsChanges)
        ->and($profile->isVerified())->toBeFalse()
        ->and($request->fresh()->note)->toBe('The NID back photo is blurry.')
        ->and(json_encode(reviewAudit(AuditAction::DoctorVerificationRejected)->metadata))->not->toContain('blurry');

    Notification::assertSentTo($profile->user, VerificationNeedsChanges::class, fn ($notification, array $channels) => $channels === ['database']);

    $this->actingAs($profile->user)->get(route('doctor-verification.show'))
        ->assertInertia(fn ($page) => $page->where('note', 'The NID back photo is blurry.'));
});

it('refuses to review a withdrawn or already reviewed request', function () {
    $request = submittedRequest();
    $admin = superAdmin();

    $this->actingAs($admin)->post(route('admin.verifications.approve', $request))->assertSessionHasNoErrors();
    $this->actingAs($admin)->post(route('admin.verifications.needs-changes', $request), ['note' => 'Changed my mind about this.'])
        ->assertSessionHasErrors(['review' => __('app.admin.verifications.not_pending')]);

    $withdrawn = submittedRequest();
    $this->actingAs($withdrawn->doctorProfile->user)->post(route('doctor-verification.withdraw'));
    $this->actingAs($admin)->post(route('admin.verifications.approve', $withdrawn))->assertSessionHasErrors('review');

    expect($request->doctorProfile->fresh()->isVerified())->toBeTrue()
        ->and($withdrawn->doctorProfile->fresh()->isVerified())->toBeFalse();
});

it('never lets a super admin review their own request', function () {
    $admin = superAdmin();
    $request = submittedRequest($admin);

    $this->actingAs($admin)->get(route('admin.verifications.show', $request))
        ->assertInertia(fn ($page) => $page->where('request.canReview', false));
    $this->actingAs($admin)->post(route('admin.verifications.approve', $request))->assertForbidden();

    expect(DoctorProfile::query()->where('user_id', $admin->id)->sole()->isVerified())->toBeFalse();
});

it('sends a super admin without two-factor to security settings when staff MFA is required', function () {
    config(['security.require_mfa_for_staff' => true]);

    $this->actingAs(superAdmin())->get(route('admin.verifications.index'))->assertRedirect(route('security.edit'));
});
