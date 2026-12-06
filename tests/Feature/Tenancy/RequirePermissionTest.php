<?php

use App\Domain\Doctors\PracticeRole;
use App\Domain\Organizations\OrganizationRole;
use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'auth', 'tenant', 'perm:patient:read'])->get('/_probe/patients', fn () => 'ok');
    Route::middleware(['web', 'auth', 'tenant', 'perm:prescription:write'])->get('/_probe/prescriptions', fn () => 'ok');
    Route::middleware(['web', 'auth', 'tenant', 'perm:patient:read,prescription:write'])->get('/_probe/both', fn () => 'ok');
    Route::middleware(['web', 'auth', 'tenant', 'perm:prescription:write'])->get('/api/_probe/prescriptions', fn () => 'ok');
    Route::middleware(['web', 'auth', 'perm:patient:read'])->get('/_probe/untenanted', fn () => 'ok');
    Route::middleware(['web', 'auth', 'tenant:optional', 'perm:patient:read'])->get('/_probe/optional', fn () => 'ok');
});

test('perm middleware gives 403 to a receptionist on prescription:write', function () {
    $user = User::factory()->create();
    joinOrganization($user, OrganizationRole::Receptionist);

    $this->actingAs($user)->get('/_probe/patients')->assertOk();
    $this->actingAs($user)->get('/_probe/prescriptions')->assertForbidden();
    $this->actingAs($user)->getJson('/api/_probe/prescriptions')->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');
});

test('perm middleware gives 200 to a practice owner', function () {
    $user = User::factory()->create();
    joinPractice($user, PracticeRole::Owner);

    $this->actingAs($user)->get('/_probe/prescriptions')->assertOk();
    $this->actingAs($user)->get('/_probe/both')->assertOk();
});

test('every listed permission is required', function () {
    $user = User::factory()->create();
    joinPractice($user, PracticeRole::Receptionist);

    $this->actingAs($user)->get('/_probe/both')->assertForbidden();
});

test('perm middleware without a resolved workspace returns 404', function () {
    $user = User::factory()->create();
    joinOrganization($user, OrganizationRole::Owner);
    joinOrganization($user, OrganizationRole::Owner);

    $this->actingAs($user)->get('/_probe/untenanted')->assertNotFound();
    $this->actingAs($user)->get('/_probe/optional')->assertNotFound();
});
