<?php

use App\Domain\Doctors\PracticeRole;
use App\Domain\Organizations\Models\Organization;
use App\Domain\Organizations\OrganizationRole;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

test('index lists only the user\'s workspaces', function () {
    $user = User::factory()->create();
    $organization = joinOrganization($user, OrganizationRole::Admin, ['name' => 'Alpha Clinic']);
    $practice = joinPractice($user, PracticeRole::Owner);
    $practice->update(['display_name' => 'Dr. Beta']);
    joinOrganization($user, attributes: ['name' => 'Closed Clinic', 'is_active' => false]);
    joinOrganization(User::factory()->create());

    $this->actingAs($user)->get(route('workspaces.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('workspaces/index')
            ->where('workspaces', [
                ['id' => "org:{$organization->id}", 'type' => 'org', 'name' => 'Alpha Clinic', 'role' => 'ORG_ADMIN'],
                ['id' => "practice:{$practice->id}", 'type' => 'practice', 'name' => 'Dr. Beta', 'role' => 'PRACTICE_OWNER'],
            ]),
        );
});

test('store sets the cookie for a member workspace', function () {
    $user = User::factory()->create();
    $organization = joinOrganization($user);

    $this->actingAs($user)
        ->post(route('workspaces.current.store'), ['workspace' => "org:{$organization->id}"])
        ->assertRedirect(route('dashboard'))
        ->assertCookie('df_tenant', "org:{$organization->id}");
});

test('store returns to the page that needed a workspace', function () {
    Route::middleware(['web', 'auth', 'tenant'])->get('/_probe', fn () => 'ok');
    $user = User::factory()->create();
    $chosen = joinOrganization($user);
    joinOrganization($user);

    $this->actingAs($user)->get('/_probe')->assertRedirect(route('workspaces.index'));

    $this->actingAs($user)
        ->post(route('workspaces.current.store'), ['workspace' => "org:{$chosen->id}", 'from' => 'picker'])
        ->assertRedirect(url('/_probe'));
});

test('the header switcher returns to the current page and leaves a stale intended url alone', function () {
    Route::middleware(['web', 'auth', 'tenant'])->get('/_probe', fn () => 'ok');
    $user = User::factory()->create();
    $chosen = joinOrganization($user);
    joinOrganization($user);

    $this->actingAs($user)->get('/_probe')->assertRedirect(route('workspaces.index'));

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->post(route('workspaces.current.store'), ['workspace' => "org:{$chosen->id}"])
        ->assertRedirect(route('profile.edit'))
        ->assertCookie('df_tenant', "org:{$chosen->id}");

    expect(session('url.intended'))->toBe(url('/_probe'));
});

test('store rejects a workspace the user is not in', function (?string $workspace) {
    $user = User::factory()->create();
    joinOrganization($user);

    $this->actingAs($user)
        ->postJson(route('workspaces.current.store'), ['workspace' => $workspace])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('workspace')
        ->assertCookieMissing('df_tenant');
})->with([
    'foreign organization' => fn () => 'org:'.Organization::factory()->create()->id,
    'inactive organization' => fn () => 'org:'.Organization::factory()->create(['is_active' => false])->id,
    'malformed' => fn () => 'org:nope',
    'missing' => fn () => null,
]);

test('dashboard shares the current workspace, workspaces and permissions', function () {
    $user = User::factory()->create();
    $organization = joinOrganization($user, OrganizationRole::Owner, ['name' => 'Alpha Clinic']);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('workspace', ['id' => "org:{$organization->id}", 'type' => 'org', 'name' => 'Alpha Clinic', 'role' => 'ORG_OWNER'])
            ->has('workspaces', 1)
            ->where('permissions', fn ($permissions) => collect($permissions)->contains('billing:manage')),
        );
});

test('dashboard shares no workspace while none is chosen', function () {
    $user = User::factory()->create();
    joinOrganization($user);
    joinPractice($user);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('workspace', null)
            ->has('workspaces', 2)
            ->where('permissions', []),
        );
});
