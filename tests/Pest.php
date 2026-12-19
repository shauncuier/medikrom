<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Auth\Models\UserRole;
use App\Domain\Auth\PlatformRole;
use App\Domain\Chambers\Models\Chamber;
use App\Domain\Chambers\Models\DoctorChamber;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Organizations\Models\Organization;
use App\Domain\Organizations\Models\OrganizationMember;
use App\Domain\Organizations\OrganizationRole;
use App\Domain\Tenancy\Tenancy;
use App\Domain\Tenancy\TenantContext;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

// Files::store refuses to run inside a transaction, so leave the one RefreshDatabase opens (the
// in-memory database is rebuilt for every test anyway).
pest()->beforeEach(fn () => DB::rollBack(0))->in('Feature/Files', 'Feature/Doctors');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

function enterWorkspace(Workspace $workspace): TenantContext
{
    $context = app(TenantContext::class);
    $context->set($workspace, $workspace->type === WorkspaceType::Practice ? PracticeRole::Owner : OrganizationRole::Owner);

    return $context;
}

/** @param  array<string, mixed>  $attributes */
function joinOrganization(User $user, OrganizationRole $role = OrganizationRole::Receptionist, array $attributes = []): Organization
{
    $organization = Organization::factory()->create($attributes);
    OrganizationMember::factory()->for($organization)->for($user)->role($role)->create();

    return $organization;
}

function joinPractice(User $user, PracticeRole $role = PracticeRole::Receptionist): DoctorProfile
{
    $practice = DoctorProfile::factory()->create();
    PracticeMember::factory()->for($practice, 'practiceDoctor')->for($user)->role($role)->create();

    return $practice;
}

/** A practice whose doctor is $owner, with $owner as PRACTICE_OWNER. */
function ownPractice(User $owner, ?string $practiceName = null): DoctorProfile
{
    $practice = DoctorProfile::factory()->for($owner)->create(['practice_name' => $practiceName]);
    PracticeMember::factory()->for($practice, 'practiceDoctor')->for($owner)->role(PracticeRole::Owner)->create();

    return $practice;
}

function joinPracticeAs(DoctorProfile $practice, User $user, PracticeRole $role): PracticeMember
{
    return PracticeMember::factory()->for($practice, 'practiceDoctor')->for($user)->role($role)->create();
}

function superAdmin(): User
{
    $admin = User::factory()->withPhone()->create();
    UserRole::factory()->for($admin)->role(PlatformRole::SuperAdmin)->create();

    return $admin;
}

/** A practice whose doctor has entered a BMDC number, with the doctor as PRACTICE_OWNER. */
function registeredDoctor(?User $doctor = null): DoctorProfile
{
    $doctor ??= User::factory()->withPhone()->create();
    $practice = DoctorProfile::factory()->registered()->for($doctor)->create();
    PracticeMember::factory()->for($practice, 'practiceDoctor')->for($doctor)->role(PracticeRole::Owner)->create();

    return $practice;
}

/** The practice's doctor sitting at a new chamber of that practice. */
function practiceChamber(DoctorProfile $practice, array $attributes = []): DoctorChamber
{
    return Tenancy::system(function () use ($practice, $attributes) {
        $chamber = Chamber::factory()->forPractice($practice)->create($attributes);

        return DoctorChamber::factory()->forPractice($practice, $chamber)->create();
    });
}

/** @return list<AuditLog> audit rows of one action, oldest first */
function chamberAudits(AuditAction $action): array
{
    return Tenancy::system(fn () => AuditLog::query()->where('action', $action)->get()->all());
}
