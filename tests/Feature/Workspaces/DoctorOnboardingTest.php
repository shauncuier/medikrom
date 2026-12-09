<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Auth\PlatformRole;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Tenancy\Tenancy;
use App\Domain\Workspaces\BmdcNumber;
use App\Domain\Workspaces\Onboarding\CreatePractice;
use App\Domain\Workspaces\Onboarding\PracticeAlreadyExists;
use App\Http\Middleware\ResolveTenant;
use App\Models\User;

function onboardingInput(array $overrides = []): array
{
    return [
        'name_en' => 'Karim Uddin',
        'name_bn' => 'করিম উদ্দিন',
        'bmdc_number' => ' a-12345 ',
        'specialty' => 'Medicine',
        ...$overrides,
    ];
}

/** @return list<AuditLog> */
function workspaceAuditRows(AuditAction $action): array
{
    return Tenancy::system(fn () => AuditLog::query()->where('action', $action)->get()->all());
}

it('shows the doctor wizard with the account name prefilled', function () {
    $user = User::factory()->withPhone()->create(['name' => 'Karim Uddin']);

    $this->actingAs($user)->get(route('onboarding.doctor.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('onboarding/doctor')
            ->where('step', 1)
            ->where('draft.name_en', 'Karim Uddin'));
});

it('creates the doctor profile, practice owner membership, platform role and workspace cookie', function () {
    $user = User::factory()->withPhone()->create();

    $response = $this->actingAs($user)->post(route('onboarding.doctor.store'), onboardingInput());

    $profile = DoctorProfile::query()->where('user_id', $user->id)->sole();

    $response->assertRedirect(route('dashboard'))
        ->assertCookie(ResolveTenant::COOKIE, "practice:{$profile->id}");

    expect($profile->display_name)->toBe('Karim Uddin')
        ->and($profile->name_bn)->toBe('করিম উদ্দিন')
        ->and($profile->bmdc_number)->toBe('A-12345')
        ->and($profile->bmdc_key)->toBe('A12345')
        ->and($profile->specialty)->toBe('Medicine')
        ->and($profile->practice_name)->toBe("Dr. Karim Uddin's practice")
        ->and($user->fresh()->hasPlatformRole(PlatformRole::Doctor))->toBeTrue()
        ->and($user->practiceMemberships()->sole()->role)->toBe(PracticeRole::Owner)
        ->and($user->workspaces()->sole()->name)->toBe("Dr. Karim Uddin's practice");

    $audit = workspaceAuditRows(AuditAction::WorkspacePracticeCreated);
    expect($audit)->toHaveCount(1)
        ->and($audit[0]->practice_doctor_id)->toBe($profile->id)
        ->and($audit[0]->entity_id)->toBe($profile->id)
        ->and(json_encode($audit[0]->metadata))->not->toContain('12345')->not->toContain('Karim');
});

it('names the practice in Bangla when the doctor works in Bangla', function () {
    $user = User::factory()->withPhone()->create(['locale' => 'bn']);

    $this->actingAs($user)
        ->post(route('onboarding.doctor.store'), onboardingInput());

    expect(DoctorProfile::query()->sole()->practice_name)->toBe('ডা. করিম উদ্দিন-এর চেম্বার');
});

it('accepts Bangla digits in the BMDC number and stores Latin digits', function () {
    $user = User::factory()->withPhone()->create();

    $this->actingAs($user)->post(route('onboarding.doctor.store'), onboardingInput(['bmdc_number' => 'এ-১২৩৪৫', 'name_bn' => null]))
        ->assertSessionHasErrors('bmdc_number');

    $this->actingAs($user)->post(route('onboarding.doctor.store'), onboardingInput(['bmdc_number' => 'A-১২৩৪৫']))
        ->assertRedirect(route('dashboard'));

    expect(DoctorProfile::query()->sole()->bmdc_number)->toBe('A-12345');
});

it('validates the wizard fields', function (array $input, string $field) {
    $user = User::factory()->withPhone()->create();

    $this->actingAs($user)->post(route('onboarding.doctor.store'), onboardingInput($input))
        ->assertSessionHasErrors($field);

    expect(DoctorProfile::query()->count())->toBe(0);
})->with([
    'missing english name' => [['name_en' => ''], 'name_en'],
    'missing bmdc' => [['bmdc_number' => ''], 'bmdc_number'],
    'bmdc without digits' => [['bmdc_number' => 'ABC'], 'bmdc_number'],
    'bmdc with symbols' => [['bmdc_number' => 'A<12345>'], 'bmdc_number'],
    'missing specialty' => [['specialty' => ''], 'specialty'],
    'long name' => [['name_en' => str_repeat('a', 101)], 'name_en'],
]);

it('refuses a BMDC number already registered, however it is written, and audits the attempt without the number', function (string $typed) {
    $existing = DoctorProfile::factory()->create(['bmdc_number' => 'A-12345', 'bmdc_key' => 'A12345']);
    $user = User::factory()->withPhone()->create();

    $this->actingAs($user)->post(route('onboarding.doctor.store'), onboardingInput(['bmdc_number' => $typed]))
        ->assertSessionHasErrors(['bmdc_number' => 'This BMDC number is already registered. Contact support.']);

    expect(DoctorProfile::query()->count())->toBe(1)
        ->and($user->practiceMemberships()->count())->toBe(0)
        ->and($user->fresh()->hasPlatformRole(PlatformRole::Doctor))->toBeFalse();

    $audit = workspaceAuditRows(AuditAction::SecurityBmdcDuplicate);
    expect($audit)->toHaveCount(1)
        ->and($audit[0]->entity_id)->toBe($existing->id)
        ->and($audit[0]->actor_user_id)->toBe($user->id)
        ->and(json_encode($audit[0]->metadata))->not->toContain('12345');
})->with(['A-12345', 'a 12345', 'A12345', 'a/12345']);

it('shows the duplicate BMDC message in Bangla', function () {
    DoctorProfile::factory()->create(['bmdc_number' => 'A-12345', 'bmdc_key' => 'A12345']);
    $user = User::factory()->withPhone()->create(['locale' => 'bn']);

    $this->actingAs($user)
        ->post(route('onboarding.doctor.store'), onboardingInput())
        ->assertSessionHasErrors(['bmdc_number' => 'এই BMDC নম্বর আগেই নিবন্ধিত হয়েছে। সাপোর্টে যোগাযোগ করুন।']);
});

it('keeps step one in the session so the wizard resumes at step two', function () {
    $user = User::factory()->withPhone()->create();

    $this->actingAs($user)->post(route('onboarding.doctor.details'), ['name_en' => 'Karim Uddin', 'name_bn' => ''])
        ->assertRedirect(route('onboarding.doctor.show'));

    $this->actingAs($user)->get(route('onboarding.doctor.show'))
        ->assertInertia(fn ($page) => $page->component('onboarding/doctor')
            ->where('step', 2)
            ->where('draft.name_en', 'Karim Uddin'));
});

it('sends users who already have a workspace or a doctor profile back to the dashboard', function (string $route, string $method) {
    $member = User::factory()->withPhone()->create();
    joinPractice($member);

    $doctor = User::factory()->withPhone()->create();
    DoctorProfile::factory()->for($doctor)->create();

    foreach ([$member, $doctor] as $user) {
        $this->actingAs($user)->{$method}(route($route), onboardingInput())->assertRedirect(route('dashboard'));
    }

    expect(DoctorProfile::query()->count())->toBe(2);
})->with([
    ['onboarding.doctor.show', 'get'],
    ['onboarding.doctor.details', 'post'],
    ['onboarding.doctor.store', 'post'],
]);

it('requires a verified account', function () {
    $user = User::factory()->unverifiedPhone()->create();

    $this->actingAs($user)->post(route('onboarding.doctor.store'), onboardingInput())
        ->assertRedirect(route('phone.verify.show'));

    $this->post(route('logout'));
    $this->post(route('onboarding.doctor.store'), onboardingInput())->assertRedirect(route('login'));

    expect(DoctorProfile::query()->count())->toBe(0);
});

it('shows the assistant path explaining how to join with an invitation', function () {
    $this->actingAs(User::factory()->withPhone()->create())
        ->get(route('onboarding.assistant'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('onboarding/assistant'));
});

it('treats a double submit as already onboarded instead of failing', function () {
    $user = User::factory()->withPhone()->create();
    $create = app(CreatePractice::class);

    $create($user, ['name_en' => 'Karim', 'name_bn' => null, 'bmdc_number' => 'A-1', 'specialty' => 'Medicine'], 'en');

    expect(fn () => $create($user, ['name_en' => 'Karim', 'name_bn' => null, 'bmdc_number' => 'A-2', 'specialty' => 'Medicine'], 'en'))
        ->toThrow(PracticeAlreadyExists::class);

    expect(DoctorProfile::query()->count())->toBe(1);
});

it('ignores leading zeros in the BMDC number when checking uniqueness, but stores it as typed', function () {
    DoctorProfile::factory()->create(['bmdc_number' => 'A-12345', 'bmdc_key' => BmdcNumber::key('A-12345')]);
    $user = User::factory()->withPhone()->create();

    $this->actingAs($user)->post(route('onboarding.doctor.store'), onboardingInput(['bmdc_number' => 'A-0012345']))
        ->assertSessionHasErrors(['bmdc_number' => 'This BMDC number is already registered. Contact support.']);

    $this->actingAs($user)->post(route('onboarding.doctor.store'), onboardingInput(['bmdc_number' => 'A-0012346']))
        ->assertRedirect(route('dashboard'));

    expect(DoctorProfile::query()->where('user_id', $user->id)->sole())
        ->bmdc_number->toBe('A-0012346')
        ->bmdc_key->toBe('A12346');
});

it('builds the BMDC key from letters and digit runs without leading zeros', function (string $typed, string $key) {
    expect(BmdcNumber::key(BmdcNumber::normalize($typed)))->toBe($key);
})->with([
    ['A-012345', 'A12345'],
    ['00123', '123'],
    ['A-0', 'A0'],
    ['B 007/01', 'B701'],
]);

it('recomputes stored BMDC keys without leading zeros, and stops on a collision', function () {
    $migration = require database_path('migrations/2026_12_09_140105_recompute_bmdc_keys_without_leading_zeros.php');
    $profile = DoctorProfile::factory()->create(['bmdc_number' => 'A-012345', 'bmdc_key' => 'A012345']);

    $migration->up();
    expect($profile->fresh()->bmdc_key)->toBe('A12345');

    DoctorProfile::factory()->create(['bmdc_number' => 'B-01', 'bmdc_key' => 'B01']);
    DoctorProfile::factory()->create(['bmdc_number' => 'B-1', 'bmdc_key' => 'B1']);

    expect(fn () => $migration->up())->toThrow(RuntimeException::class);
});
