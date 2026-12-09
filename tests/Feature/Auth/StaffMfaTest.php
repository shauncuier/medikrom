<?php

use App\Domain\Auth\Models\UserRole;
use App\Domain\Auth\PlatformRole;
use App\Domain\Auth\StaffMfa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    config(['security.require_mfa_for_staff' => true]);
});

function withPlatformRole(PlatformRole $role): User
{
    $user = User::factory()->create();
    UserRole::factory()->for($user)->role($role)->create();

    return $user;
}

test('staff without two-factor are sent to security settings', function (Closure $staff) {
    $user = $staff();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertRedirect(route('security.edit'))
        ->assertSessionHas('status', 'mfa-required');
})->with([
    'doctor' => fn () => withPlatformRole(PlatformRole::Doctor),
    'super admin' => fn () => withPlatformRole(PlatformRole::SuperAdmin),
    'practice member' => function () {
        $user = User::factory()->create();
        joinPractice($user);

        return $user;
    },
    'organization member' => function () {
        $user = User::factory()->create();
        joinOrganization($user);

        return $user;
    },
]);

test('staff can still reach security settings, password confirmation and log out', function () {
    $user = withPlatformRole(PlatformRole::Doctor);

    $this->actingAs($user)->get(route('security.edit'))->assertRedirect(route('password.confirm'));
    $this->actingAs($user)->get(route('password.confirm'))->assertOk();
    $this->actingAs($user)->post(route('logout'))->assertRedirect(route('home'));
});

test('staff with confirmed two-factor pass', function () {
    $user = User::factory()->withTwoFactor()->create();
    UserRole::factory()->for($user)->role(PlatformRole::Doctor)->create();

    $this->actingAs($user)->get(route('dashboard'))->assertOk();
});

test('a passkey counts as MFA', function () {
    $user = withPlatformRole(PlatformRole::Doctor);
    $user->passkeys()->forceCreate([
        'name' => 'Phone',
        'credential_id' => 'credential-1',
        'credential' => ['id' => 'credential-1'],
    ]);

    $this->actingAs($user)->get(route('dashboard'))->assertOk();
});

test('patients are exempt', function () {
    $this->actingAs(withPlatformRole(PlatformRole::Patient))->get(route('dashboard'))->assertOk();
    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk();
});

test('nothing is required when the setting is off', function () {
    config(['security.require_mfa_for_staff' => false]);

    $this->actingAs(withPlatformRole(PlatformRole::Doctor))->get(route('dashboard'))->assertOk();
});

test('the setting is on by default only in production', function (string $environment, bool $required) {
    config(['security.require_mfa_for_staff' => null]);
    app()->detectEnvironment(fn () => $environment);

    expect(StaffMfa::required())->toBe($required);
})->with([
    ['production', true],
    ['local', false],
    ['testing', false],
    ['e2e', false],
]);

test('whether a user is staff is worked out once per request', function () {
    $user = withPlatformRole(PlatformRole::Doctor);
    $request = Request::create('/dashboard');

    DB::enableQueryLog();
    expect(StaffMfa::isStaff($request, $user))->toBeTrue();
    $queries = count(DB::getQueryLog());
    expect(StaffMfa::isStaff($request, $user))->toBeTrue()
        ->and(count(DB::getQueryLog()))->toBe($queries)
        ->and(StaffMfa::isStaff(Request::create('/dashboard'), $user))->toBeTrue()
        ->and(count(DB::getQueryLog()))->toBeGreaterThan($queries);
});
