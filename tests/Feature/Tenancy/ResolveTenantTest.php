<?php

use App\Domain\Auth\Models\UserRole;
use App\Domain\Auth\PlatformRole;
use App\Domain\Organizations\Models\Organization;
use App\Domain\Organizations\Models\OrganizationMember;
use App\Domain\Tenancy\TenantContext;
use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $probe = fn () => response()->json(['workspace' => (string) app(TenantContext::class)->workspace()]);

    Route::middleware(['web', 'auth', 'tenant'])->get('/_probe', $probe);
    Route::middleware(['web', 'auth', 'tenant'])->get('/_probe/pdf', $probe)->defaults('tenant_query', true);
    Route::middleware(['web', 'auth', 'tenant'])->get('/api/_probe', $probe);
});

it('uses the only workspace when none is chosen', function () {
    $user = User::factory()->create();
    $organization = joinOrganization($user);

    $this->actingAs($user)->get('/_probe')
        ->assertOk()
        ->assertJson(['workspace' => "org:{$organization->id}"]);
});

it('uses the only practice workspace when none is chosen', function () {
    $user = User::factory()->create();
    $practice = joinPractice($user);

    $this->actingAs($user)->getJson('/api/_probe')
        ->assertOk()
        ->assertJson(['workspace' => "practice:{$practice->id}"]);
});

test('user without workspaces is redirected to dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/_probe')->assertRedirect(route('dashboard'));
    $this->actingAs($user)->get(route('dashboard'))->assertOk();
});

it('sends users with several workspaces to the picker', function () {
    $user = User::factory()->create();
    joinOrganization($user);
    joinPractice($user);

    $this->actingAs($user)->get('/_probe')->assertRedirect(route('workspaces.index'));

    expect(session('url.intended'))->toBe(url('/_probe'));
});

it('returns 404 on the api when no workspace can be chosen', function (int $memberships) {
    $user = User::factory()->create();
    for ($i = 0; $i < $memberships; $i++) {
        joinOrganization($user);
    }

    $this->actingAs($user)->getJson('/api/_probe')->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
})->with([0, 2]);

test('malformed tenant header returns 404', function (string $header) {
    $user = User::factory()->create();
    joinOrganization($user);

    $this->actingAs($user)->withHeader('X-Tenant', $header)->get('/_probe')->assertNotFound();
    $this->actingAs($user)->withHeader('X-Tenant', $header)->getJson('/api/_probe')->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
})->with(['org:not-a-uuid', 'practice:', 'foo', '']);

test('a workspace the user is not in returns 404 via header', function () {
    $user = User::factory()->create();
    joinOrganization($user);
    $foreign = Organization::factory()->create();

    $this->actingAs($user)->withHeader('X-Tenant', "org:{$foreign->id}")->get('/_probe')->assertNotFound();
    $this->actingAs($user)->withHeader('X-Tenant', "org:{$foreign->id}")->getJson('/api/_probe')->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
});

test('the header selects among several workspaces and wins over the cookie', function () {
    $user = User::factory()->create();
    $first = joinOrganization($user);
    $second = joinPractice($user);

    $this->actingAs($user)
        ->withCookie('df_tenant', "org:{$first->id}")
        ->withHeader('X-Tenant', "practice:{$second->id}")
        ->get('/_probe')
        ->assertOk()
        ->assertJson(['workspace' => "practice:{$second->id}"]);
});

test('an invalid header does not fall back to a valid cookie', function () {
    $user = User::factory()->create();
    $mine = joinOrganization($user);
    $foreign = Organization::factory()->create();

    $this->actingAs($user)
        ->withCookie('df_tenant', "org:{$mine->id}")
        ->withHeader('X-Tenant', "org:{$foreign->id}")
        ->get('/_probe')
        ->assertNotFound();
});

test('the cookie selects among several workspaces', function () {
    $user = User::factory()->create();
    joinOrganization($user);
    $chosen = joinOrganization($user);

    $this->actingAs($user)
        ->withCookie('df_tenant', "org:{$chosen->id}")
        ->get('/_probe')
        ->assertOk()
        ->assertJson(['workspace' => "org:{$chosen->id}"]);
});

test('a stale cookie is cleared and falls back', function () {
    $user = User::factory()->create();
    $kept = joinOrganization($user);
    $removed = joinOrganization($user);
    OrganizationMember::query()->where('organization_id', $removed->id)->delete();

    $this->actingAs($user)
        ->withCookie('df_tenant', "org:{$removed->id}")
        ->get('/_probe')
        ->assertOk()
        ->assertJson(['workspace' => "org:{$kept->id}"])
        ->assertCookieExpired('df_tenant');

    joinPractice($user);

    $this->actingAs($user)
        ->withCookie('df_tenant', "org:{$removed->id}")
        ->get('/_probe')
        ->assertRedirect(route('workspaces.index'))
        ->assertCookieExpired('df_tenant');
});

test('a malformed cookie is cleared and treated as absent', function () {
    $user = User::factory()->create();
    $organization = joinOrganization($user);

    $this->actingAs($user)
        ->withCookie('df_tenant', 'garbage')
        ->get('/_probe')
        ->assertOk()
        ->assertJson(['workspace' => "org:{$organization->id}"])
        ->assertCookieExpired('df_tenant');
});

test('an inactive organization is not a workspace', function () {
    $user = User::factory()->create();
    $inactive = joinOrganization($user, attributes: ['is_active' => false]);

    $this->actingAs($user)->withHeader('X-Tenant', "org:{$inactive->id}")->get('/_probe')->assertNotFound();
    $this->flushHeaders()->actingAs($user)->withCookie('df_tenant', "org:{$inactive->id}")->get('/_probe')
        ->assertRedirect(route('dashboard'))
        ->assertCookieExpired('df_tenant');
});

test('query tenant is ignored on routes without the flag', function () {
    $user = User::factory()->create();
    $first = joinOrganization($user);
    joinOrganization($user);

    $this->actingAs($user)->get("/_probe?tenant=org:{$first->id}")
        ->assertRedirect(route('workspaces.index'));

    $this->actingAs($user)->get("/_probe/pdf?tenant=org:{$first->id}")
        ->assertOk()
        ->assertJson(['workspace' => "org:{$first->id}"]);
});

test('query tenant on a flagged route must be a membership', function () {
    $user = User::factory()->create();
    joinOrganization($user);
    $foreign = Organization::factory()->create();

    $this->actingAs($user)->get("/_probe/pdf?tenant=org:{$foreign->id}")->assertNotFound();
    $this->actingAs($user)->get('/_probe/pdf?tenant=nonsense')->assertNotFound();
});

test('a super admin without membership gets 404', function () {
    $admin = User::factory()->create();
    UserRole::factory()->for($admin)->role(PlatformRole::SuperAdmin)->create();
    $organization = Organization::factory()->create();

    $this->actingAs($admin)->withHeader('X-Tenant', "org:{$organization->id}")->get('/_probe')->assertNotFound();
    $this->actingAs($admin)->withHeader('X-Tenant', "org:{$organization->id}")->getJson('/api/_probe')->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
});
