<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Audit\ImmutableAuditLog;
use App\Domain\Tenancy\Tenancy;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceType;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

function makeLog(array $attributes = []): AuditLog
{
    return AuditLog::create([
        'action' => AuditAction::WorkspaceSwitch,
        'metadata' => ['to' => 'org:x'],
        ...$attributes,
    ]);
}

it('creates rows with a uuid, enum action, array metadata and no updated_at', function () {
    $log = makeLog()->fresh();

    expect($log->id)->toBeUuid()
        ->and($log->action)->toBe(AuditAction::WorkspaceSwitch)
        ->and($log->metadata)->toBe(['to' => 'org:x'])
        ->and($log->created_at)->not->toBeNull()
        ->and(array_key_exists('updated_at', $log->getAttributes()))->toBeFalse()
        ->and(AuditAction::TenancySystem->value)->toBe('tenancy.system')
        ->and(AuditAction::SecurityCrossTenantDenied->value)->toBe('security.cross_tenant_denied');
});

it('refuses to save, delete or force delete an existing row', function () {
    $log = makeLog();

    $log->action = AuditAction::TenancySystem;
    expect(fn () => $log->save())->toThrow(ImmutableAuditLog::class);
    expect(fn () => $log->update(['metadata' => []]))->toThrow(ImmutableAuditLog::class);
    expect(fn () => $log->delete())->toThrow(ImmutableAuditLog::class);
    expect(fn () => $log->forceDelete())->toThrow(ImmutableAuditLog::class);
    expect(AuditLog::count())->toBe(1);
});

it('refuses builder writes', function (string $method, array $arguments) {
    makeLog();

    expect(fn () => AuditLog::query()->{$method}(...$arguments))->toThrow(ImmutableAuditLog::class);
    expect(AuditLog::first()->action)->toBe(AuditAction::WorkspaceSwitch);
})->with([
    'update' => ['update', [['action' => 'x']]],
    'delete' => ['delete', []],
    'forceDelete' => ['forceDelete', []],
    'increment' => ['increment', ['id']],
    'decrement' => ['decrement', ['id']],
    'upsert' => ['upsert', [[['id' => 'a', 'action' => 'x']], ['id']]],
    'truncate' => ['truncate', []],
]);

it('is rejected by the database trigger even for raw writes inside Tenancy::system()', function () {
    makeLog();

    Tenancy::system(function () {
        expect(fn () => DB::table('audit_logs')->update(['action' => 'x']))->toThrow(QueryException::class, 'append-only');
        expect(fn () => DB::table('audit_logs')->delete())->toThrow(QueryException::class, 'append-only');
    });
});

it('only nulls actor_user_id when the user is deleted', function () {
    $user = User::factory()->create();
    $log = makeLog(['actor_user_id' => $user->id, 'entity_type' => 'user', 'entity_id' => $user->id]);

    $user->delete();
    $row = DB::table('audit_logs')->where('id', $log->id)->first();

    expect($row->actor_user_id)->toBeNull()
        ->and($row->action)->toBe('workspace.switch')
        ->and($row->entity_id)->toBe($user->id)
        ->and($row->metadata)->toContain('org:x');
});

it('allows rows without a workspace and relates the actor', function () {
    $user = User::factory()->create();
    $log = makeLog(['actor_user_id' => $user->id]);

    expect($log->organization_id)->toBeNull()
        ->and($log->practice_doctor_id)->toBeNull()
        ->and($log->actor->is($user))->toBeTrue();
});

it('reads through scopes, newest first', function () {
    $user = User::factory()->create();
    $org = joinOrganization($user);
    $workspace = new Workspace(WorkspaceType::Organization, $org->id);

    $old = makeLog(['actor_user_id' => $user->id, 'organization_id' => $org->id, 'entity_type' => 'doc', 'entity_id' => 'e1', 'created_at' => now()->subDays(3)]);
    $new = makeLog(['action' => AuditAction::TenancySystem, 'created_at' => now()]);
    $other = makeLog(['organization_id' => (string) fake()->uuid(), 'created_at' => now()->subDay()]);

    Tenancy::system(function () use ($user, $workspace, $old, $new, $other) {
        // Entering system mode wrote its own tenancy.system row; the scopes under test ignore it.
        $entry = AuditLog::query()->latestFirst()->value('id');
        $ids = fn ($query) => $query->pluck('id')->reject(fn ($id) => $id === $entry)->values()->all();

        expect($ids(AuditLog::query()->latestFirst()))->toBe([$new->id, $other->id, $old->id])
            ->and($ids(AuditLog::forAction(AuditAction::TenancySystem)))->toBe([$new->id])
            ->and($ids(AuditLog::forActor($user->id)))->toBe([$old->id])
            ->and($ids(AuditLog::forWorkspace($workspace)))->toBe([$old->id])
            ->and($ids(AuditLog::forEntity('doc', 'e1')))->toBe([$old->id])
            ->and($ids(AuditLog::between(now()->subDays(2), now()->addMinute())->latestFirst()))->toBe([$new->id, $other->id]);
    });
});
