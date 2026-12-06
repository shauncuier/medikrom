<?php

use App\Domain\Organizations\Models\OrganizationMember;
use App\Domain\Tenancy\TenantContext;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

// Tab A shows workspace A; tab B then switched to B, which moved the df_tenant cookie.
beforeEach(function () {
    Route::middleware(['web', 'auth', 'tenant'])->post('/_probe/write', fn () => response()->json([
        'workspace' => (string) app(TenantContext::class)->workspace(),
    ]));

    $this->user = User::factory()->create();
    $this->a = 'org:'.joinOrganization($this->user, attributes: ['name' => 'Alpha'])->id;
    $this->b = 'org:'.joinOrganization($this->user, attributes: ['name' => 'Beta'])->id;
    $this->withCredentials()->withCookie('df_tenant', $this->b);
});

test('a write from the stale tab lands in the workspace that tab shows', function () {
    $this->actingAs($this->user)->postJson('/_probe/write')->assertJson(['workspace' => $this->b]);

    $this->actingAs($this->user)
        ->withHeader('X-Tenant', $this->a)
        ->postJson('/_probe/write')
        ->assertOk()
        ->assertJson(['workspace' => $this->a]);

    $this->actingAs($this->user)
        ->withHeader('X-Tenant', $this->a)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('workspace.id', $this->a));
});

test('a stale tab naming a workspace the user has left gets 404', function () {
    OrganizationMember::where('user_id', $this->user->id)
        ->where('organization_id', substr($this->a, 4))
        ->delete();

    $this->actingAs($this->user)
        ->withHeader('X-Tenant', $this->a)
        ->postJson('/_probe/write')
        ->assertNotFound();

    $this->actingAs($this->user)
        ->withHeader('X-Tenant', $this->a)
        ->get(route('dashboard'))
        ->assertNotFound();
});

test('switching works even when an old or revoked workspace header comes along', function () {
    $c = 'org:'.joinOrganization($this->user, attributes: ['name' => 'Gamma'])->id;
    OrganizationMember::where('user_id', $this->user->id)
        ->where('organization_id', substr($this->a, 4))
        ->delete();

    foreach ([$this->a, $this->b] as $stale) {
        $this->actingAs($this->user)
            ->withHeader('X-Tenant', $stale)
            ->from(route('dashboard'))
            ->post(route('workspaces.current.store'), ['workspace' => $c])
            ->assertRedirect(route('dashboard'))
            ->assertCookie('df_tenant', $c);
    }
});
