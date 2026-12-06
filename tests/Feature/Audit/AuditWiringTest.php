<?php

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Organizations\Models\Organization;
use App\Domain\Tenancy\Tenancy;
use App\Domain\Tenancy\TenantContext;
use App\Http\Middleware\AssignRequestId;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

final class AuditWiringProbe
{
    public static function run(): void
    {
        Tenancy::system(fn () => null);
    }
}

function auditRows(?AuditAction $action = null): array
{
    return AuditLog::query()
        ->when($action, fn ($query) => $query->where('action', $action))
        ->get()
        ->all();
}

beforeEach(function () {
    $probe = fn () => response()->json(['workspace' => (string) app(TenantContext::class)->workspace()]);

    Route::middleware(['web', 'auth', 'tenant'])->get('/_probe', $probe);
    Route::middleware(['web', 'auth', 'tenant'])->get('/_probe/pdf', $probe)->defaults('tenant_query', true);
});

it('writes exactly one audit row when entering system mode, from a class caller', function () {
    AuditWiringProbe::run();

    $rows = auditRows();

    expect($rows)->toHaveCount(1)
        ->and($rows[0]->action)->toBe(AuditAction::TenancySystem)
        ->and($rows[0]->metadata)->toBe(['caller' => AuditWiringProbe::class.'::run']);
});

it('writes an allowed caller value when system mode is entered from a closure', function () {
    $enter = function () {
        Tenancy::system(fn () => null);
    };
    $enter();

    $rows = auditRows(AuditAction::TenancySystem);

    expect($rows)->toHaveCount(1)
        ->and($rows[0]->metadata['caller'])->toMatch('/^[A-Za-z0-9_.:\\\\-]+$/D');
});

it('records the audit row before system mode is entered', function () {
    Tenancy::system(function () {
        expect(app(TenantContext::class)->inSystemMode())->toBeTrue();
    });

    expect(auditRows())->toHaveCount(1);
});

it('records a workspace switch with the previous and the new workspace', function () {
    $user = User::factory()->create();
    $first = joinOrganization($user);
    $second = joinOrganization($user);

    $this->actingAs($user)
        ->withCookie('df_tenant', "org:{$first->id}")
        ->post(route('workspaces.current.store'), ['workspace' => "org:{$second->id}"])
        ->assertRedirect();

    $rows = auditRows(AuditAction::WorkspaceSwitch);

    expect($rows)->toHaveCount(1)
        ->and($rows[0]->actor_user_id)->toBe($user->id)
        ->and($rows[0]->metadata)->toBe(['from' => "org:{$first->id}", 'to' => "org:{$second->id}"]);
});

it('omits from when no workspace was selected before', function () {
    $user = User::factory()->create();
    $organization = joinOrganization($user);

    $this->actingAs($user)
        ->post(route('workspaces.current.store'), ['workspace' => "org:{$organization->id}"])
        ->assertRedirect();

    expect(auditRows(AuditAction::WorkspaceSwitch)[0]->metadata)->toBe(['to' => "org:{$organization->id}"]);
});

it('does not record a switch that fails validation', function () {
    $user = User::factory()->create();
    joinOrganization($user);

    $this->actingAs($user)->post(route('workspaces.current.store'), ['workspace' => 'org:01234567-8901-7234-8567-890123456789']);

    expect(auditRows())->toBeEmpty();
});

it('refuses a foreign workspace in the header with 404 and one denial row', function () {
    $user = User::factory()->create();
    joinOrganization($user);
    $foreign = Organization::factory()->create();

    $this->actingAs($user)->withHeader('X-Tenant', "org:{$foreign->id}")->get('/_probe')->assertNotFound();

    $rows = auditRows(AuditAction::SecurityCrossTenantDenied);

    expect($rows)->toHaveCount(1)
        ->and($rows[0]->actor_user_id)->toBe($user->id)
        ->and($rows[0]->metadata)->toBe(['requested' => "org:{$foreign->id}", 'source' => 'header']);
});

it('records a denial for a foreign workspace in the flagged query', function () {
    $user = User::factory()->create();
    joinOrganization($user);
    $foreign = Organization::factory()->create();

    $this->actingAs($user)->get("/_probe/pdf?tenant=org:{$foreign->id}")->assertNotFound();

    expect(auditRows(AuditAction::SecurityCrossTenantDenied)[0]->metadata)
        ->toBe(['requested' => "org:{$foreign->id}", 'source' => 'query']);
});

it('records nothing for a malformed header', function (string $value) {
    $user = User::factory()->create();
    joinOrganization($user);
    $foreign = Organization::factory()->create();

    $this->actingAs($user)->withHeader('X-Tenant', str_replace('{id}', $foreign->id, $value))->get('/_probe')->assertNotFound();

    expect(auditRows())->toBeEmpty();
})->with(['not-a-workspace', 'org:{id}x', 'team:{id}']);

it('records nothing for a stale cookie', function () {
    $user = User::factory()->create();
    $organization = joinOrganization($user);
    $foreign = Organization::factory()->create();

    $this->actingAs($user)->withCookie('df_tenant', "org:{$foreign->id}")->get('/_probe')
        ->assertOk()->assertJson(['workspace' => "org:{$organization->id}"]);

    expect(auditRows())->toBeEmpty();
});

it('records nothing for a workspace the user belongs to', function () {
    $user = User::factory()->create();
    $organization = joinOrganization($user);

    $this->actingAs($user)->withHeader('X-Tenant', "org:{$organization->id}")->get('/_probe')->assertOk();

    expect(auditRows())->toBeEmpty();
});

it('stores no ip hash for console and queue runs, but keeps it under tests', function () {
    $request = Request::create('/x', 'GET', server: ['REMOTE_ADDR' => '127.0.0.1']);
    $request->headers->set(AssignRequestId::HEADER, 'req-12345678');
    app()->instance('request', $request);

    expect(Audit::record(AuditAction::TenancySystem)->ip_hash)->not->toBeNull();

    // Pest runs in the console; any non-testing environment is a real console or queue process.
    app()->detectEnvironment(fn () => 'local');

    expect(app()->runningInConsole())->toBeTrue()
        ->and(Audit::record(AuditAction::TenancySystem)->ip_hash)->toBeNull();
});

it('records an anonymous class caller without a filesystem path', function () {
    $caller = new class
    {
        public function go(): void
        {
            Tenancy::system(fn () => null);
        }
    };
    $caller->go();

    $recorded = auditRows(AuditAction::TenancySystem)[0]->metadata['caller'];

    expect($recorded)->toBe('class-anonymous::go')
        ->and($recorded)->not->toContain('/');
});
