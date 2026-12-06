<?php

use App\Domain\Auth\Models\UserRole;
use App\Domain\Auth\PlatformRole;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Organizations\Models\Organization;
use App\Domain\Organizations\Models\OrganizationMember;
use App\Domain\Organizations\OrganizationRole;
use App\Domain\Organizations\OrganizationType;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

it('loads organization and practice memberships with enum-cast roles', function () {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    $profile = DoctorProfile::factory()->create();

    OrganizationMember::factory()->for($organization)->for($user)->role(OrganizationRole::Owner)->create();
    PracticeMember::factory()->for($profile, 'practiceDoctor')->for($user)->role(PracticeRole::Owner)->create();

    $user = $user->fresh();

    expect($user->organizationMemberships)->toHaveCount(1)
        ->and($user->organizationMemberships->first()->role)->toBe(OrganizationRole::Owner)
        ->and($user->organizationMemberships->first()->organization->is($organization))->toBeTrue()
        ->and($user->practiceMemberships)->toHaveCount(1)
        ->and($user->practiceMemberships->first()->role)->toBe(PracticeRole::Owner)
        ->and($user->practiceMemberships->first()->practiceDoctor->is($profile))->toBeTrue()
        ->and($organization->type)->toBeInstanceOf(OrganizationType::class);
});

it('rejects a duplicate organization membership', function () {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();

    OrganizationMember::factory()->for($organization)->for($user)->create();
    OrganizationMember::factory()->for($organization)->for($user)->create();
})->throws(UniqueConstraintViolationException::class);

it('rejects a duplicate practice membership', function () {
    $user = User::factory()->create();
    $profile = DoctorProfile::factory()->create();

    PracticeMember::factory()->for($profile, 'practiceDoctor')->for($user)->create();
    PracticeMember::factory()->for($profile, 'practiceDoctor')->for($user)->create();
})->throws(UniqueConstraintViolationException::class);

it('checks platform roles and exposes the doctor profile', function () {
    $user = User::factory()->create();
    expect($user->hasPlatformRole(PlatformRole::Doctor))->toBeFalse();

    UserRole::create(['user_id' => $user->id, 'role' => PlatformRole::Doctor]);
    $profile = DoctorProfile::factory()->for($user)->create();

    $user = $user->fresh();

    expect($user->hasPlatformRole(PlatformRole::Doctor))->toBeTrue()
        ->and($user->hasPlatformRole(PlatformRole::Patient))->toBeFalse()
        ->and($user->platformRoles->first()->role)->toBe(PlatformRole::Doctor)
        ->and($user->doctorProfile->is($profile))->toBeTrue();
});
