<?php

use App\Domain\Auth\PlatformRole;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Organizations\Models\Organization;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoWorkspaceSeeder;
use Illuminate\Support\Facades\Hash;

function seededWorkspaces(string $email): array
{
    return User::where('email', $email)->firstOrFail()->workspaces()
        ->map(fn ($membership) => [$membership->name, $membership->role->value])
        ->all();
}

it('seeds the demo workspaces idempotently', function () {
    $this->seed(DemoWorkspaceSeeder::class);
    $this->seed(DemoWorkspaceSeeder::class);

    expect(User::count())->toBe(7)
        ->and(Organization::count())->toBe(1)
        ->and(DoctorProfile::count())->toBe(1)
        ->and(Organization::first())->name->toBe('Demo Clinic')->is_demo->toBeTrue()
        ->and(DoctorProfile::first()->is_demo)->toBeTrue();

    expect(seededWorkspaces('owner@example.com'))->toBe([['Demo Clinic', 'ORG_OWNER']])
        ->and(seededWorkspaces('admin@example.com'))->toBe([['Demo Clinic', 'ORG_ADMIN']])
        ->and(seededWorkspaces('accounts@example.com'))->toBe([['Demo Clinic', 'ACCOUNTANT']])
        ->and(seededWorkspaces('reception@example.com'))->toHaveCount(2)
        ->and(seededWorkspaces('doctor@example.com'))->toHaveCount(2)
        ->and(seededWorkspaces('patient@example.com'))->toBe([])
        ->and(seededWorkspaces('superadmin@example.com'))->toBe([]);
});

it('gives the demo users verified emails, the shared password and platform roles', function () {
    $this->seed(DatabaseSeeder::class);

    $doctor = User::where('email', 'doctor@example.com')->firstOrFail();
    $patient = User::where('email', 'patient@example.com')->firstOrFail();

    expect(User::whereNull('email_verified_at')->count())->toBe(0)
        ->and(Hash::check('password', $doctor->password))->toBeTrue()
        ->and($doctor->hasPlatformRole(PlatformRole::Doctor))->toBeTrue()
        ->and($doctor->doctorProfile->display_name)->toBe("Dr. Demo's Practice")
        ->and($patient->hasPlatformRole(PlatformRole::Patient))->toBeTrue()
        ->and(User::where('email', 'superadmin@example.com')->firstOrFail()->hasPlatformRole(PlatformRole::SuperAdmin))->toBeTrue()
        ->and(User::where('email', 'test@example.com')->exists())->toBeFalse();
});

it('flags every demo user as demo data', function () {
    $this->seed(DatabaseSeeder::class);
    $other = User::factory()->create();

    expect(User::where('is_demo', true)->count())->toBe(7)
        ->and($other->fresh()->is_demo)->toBeFalse();
});

it('does not seed demo accounts in production', function (string $environment) {
    app()->detectEnvironment(fn () => $environment);

    $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])->assertSuccessful();

    expect(User::count())->toBe(0)
        ->and(Organization::count())->toBe(0);
})->with(['production', 'staging']);

it('seeds demo accounts outside local only when SEED_DEMO is set', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['app.seed_demo' => true]);

    $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])->assertSuccessful();

    expect(User::where('is_demo', true)->count())->toBe(7);
});

it('gives the demo admin one unread invitation in the inbox, once', function () {
    $this->seed(DemoWorkspaceSeeder::class);
    $this->seed(DemoWorkspaceSeeder::class);

    $admin = User::where('email', 'admin@example.com')->firstOrFail();

    expect($admin->unreadNotifications()->count())->toBe(1)
        ->and($admin->notifications()->sole()->type)->toBe('invitation.sent')
        ->and(User::where('email', 'patient@example.com')->firstOrFail()->notifications()->count())->toBe(0);
});
