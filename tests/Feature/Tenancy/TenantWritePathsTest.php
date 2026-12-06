<?php

use App\Domain\Tenancy\Tenancy;
use App\Domain\Tenancy\TenantMismatch;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceType;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Fixtures\TenantProbe;

beforeEach(function () {
    TenantProbe::migrate();

    $this->a = new Workspace(WorkspaceType::Organization, (string) Str::uuid7());
    $this->b = new Workspace(WorkspaceType::Organization, (string) Str::uuid7());
    $this->practice = new Workspace(WorkspaceType::Practice, (string) Str::uuid7());

    [$this->aRow, $this->bRow] = Tenancy::system(fn () => [
        TenantProbe::create(['organization_id' => $this->a->id, 'name' => 'a1', 'amount' => 10]),
        TenantProbe::create(['organization_id' => $this->b->id, 'name' => 'b1', 'amount' => 100]),
    ]);

    enterWorkspace($this->a);
});

/** @return array<string, int> row counts per owner, read without any scope */
function owners(): array
{
    return DB::table('tenant_probes')
        ->selectRaw('coalesce(organization_id, practice_doctor_id) as owner, count(*) as total')
        ->groupBy('owner')
        ->pluck('total', 'owner')
        ->map(fn ($total) => (int) $total)
        ->all();
}

function bRowUntouched(): void
{
    $row = DB::table('tenant_probes')->where('name', 'b1')->first();

    expect($row)->not->toBeNull()
        ->and($row->organization_id)->toBe(test()->b->id)
        ->and((int) $row->amount)->toBe(100);
}

it('rejects upserts that could move or overwrite another workspace row', function () {
    $takeover = [['id' => $this->bRow->id, 'organization_id' => $this->a->id, 'name' => 'x']];

    expect(fn () => TenantProbe::upsert($takeover, ['id'], ['organization_id']))->toThrow(TenantMismatch::class)
        ->and(fn () => TenantProbe::upsert($takeover, ['id'], ['name']))->toThrow(TenantMismatch::class)
        ->and(fn () => TenantProbe::upsert($takeover, ['id']))->toThrow(TenantMismatch::class)
        ->and(fn () => TenantProbe::upsert([['organization_id' => $this->b->id, 'name' => 'b1', 'amount' => 0]], ['organization_id', 'name'], ['amount']))
        ->toThrow(TenantMismatch::class)
        ->and(fn () => TenantProbe::upsert([['id' => $this->bRow->id, 'name' => 'fresh', 'amount' => 0]], ['organization_id', 'name'], ['amount']))
        ->toThrow(QueryException::class)
        ->and(fn () => Tenancy::system(fn () => TenantProbe::upsert($takeover, ['id'], ['organization_id'])))
        ->toThrow(TenantMismatch::class);

    bRowUntouched();
});

it('upserts within the current workspace keyed by the tenant column', function () {
    TenantProbe::upsert([
        ['name' => 'a1', 'amount' => 11],
        ['name' => 'a2', 'amount' => 22],
    ], ['organization_id', 'name'], ['amount']);

    expect(TenantProbe::orderBy('name')->pluck('amount', 'name')->all())->toBe(['a1' => 11, 'a2' => 22])
        ->and(owners())->toBe([$this->a->id => 2, $this->b->id => 1]);
    bRowUntouched();
});

it('rejects builder inserts into another workspace', function (string $method) {
    $row = ['id' => (string) Str::uuid7(), 'organization_id' => $this->b->id, 'name' => 'x', 'amount' => 0];

    expect(fn () => TenantProbe::query()->{$method}($row))->toThrow(TenantMismatch::class)
        ->and(fn () => TenantProbe::query()->{$method}([...$row, 'organization_id' => null, 'practice_doctor_id' => $this->practice->id]))
        ->toThrow(TenantMismatch::class);

    expect(owners())->toBe([$this->a->id => 1, $this->b->id => 1]);
})->with(['insert', 'insertOrIgnore', 'insertGetId', 'fillAndInsert', 'fillAndInsertOrIgnore']);

it('fills the tenant column on builder inserts', function () {
    TenantProbe::insert([
        ['id' => (string) Str::uuid7(), 'name' => 'x', 'amount' => 1],
        ['id' => (string) Str::uuid7(), 'name' => 'y', 'amount' => 2],
    ]);
    TenantProbe::insertOrIgnore(['id' => (string) Str::uuid7(), 'name' => 'z', 'amount' => 3]);
    TenantProbe::fillAndInsert([['name' => 'w', 'amount' => 4]]);

    expect(owners())->toBe([$this->a->id => 5, $this->b->id => 1])
        ->and(TenantProbe::count())->toBe(5);
});

it('refuses writes it cannot confine outside system mode', function (Closure $write) {
    expect(fn () => $write())->toThrow(TenantMismatch::class);
    expect(owners())->toBe([$this->a->id => 1, $this->b->id => 1]);
    bRowUntouched();
})->with([
    'insertUsing' => fn () => TenantProbe::query()->insertUsing(
        ['id', 'organization_id', 'name', 'amount'],
        DB::table('tenant_probes')->selectRaw("id || 'x', organization_id, name || 'x', amount")->where('name', 'b1'),
    ),
    'insertOrIgnoreUsing' => fn () => TenantProbe::query()->insertOrIgnoreUsing(
        ['id', 'organization_id', 'name', 'amount'],
        DB::table('tenant_probes')->selectRaw("id || 'x', organization_id, name || 'x', amount")->where('name', 'b1'),
    ),
    'updateOrInsert' => fn () => TenantProbe::query()->updateOrInsert(['id' => test()->bRow->id], ['amount' => 0]),
    'truncate' => fn () => TenantProbe::query()->truncate(),
]);

it('allows unconfinable writes in system mode', function () {
    Tenancy::system(fn () => TenantProbe::query()->truncate());

    expect(owners())->toBe([]);
});

it('rejects builder updates that reassign tenant columns', function (Closure $write) {
    expect(fn () => $write())->toThrow(TenantMismatch::class)
        ->and(fn () => Tenancy::system($write))->toThrow(TenantMismatch::class);

    expect(owners())->toBe([$this->a->id => 1, $this->b->id => 1]);
})->with([
    'update' => fn () => TenantProbe::query()->update(['organization_id' => test()->b->id]),
    'qualified update' => fn () => TenantProbe::query()->update(['tenant_probes.organization_id' => test()->b->id]),
    'update other column' => fn () => TenantProbe::query()->update(['practice_doctor_id' => test()->practice->id]),
    'increment extra' => fn () => TenantProbe::query()->increment('amount', 1, ['organization_id' => test()->b->id]),
    'decrement extra' => fn () => TenantProbe::query()->decrement('amount', 1, ['organization_id' => test()->b->id]),
    'incrementEach extra' => fn () => TenantProbe::query()->incrementEach(['amount' => 1], ['organization_id' => test()->b->id]),
    'decrementEach extra' => fn () => TenantProbe::query()->decrementEach(['amount' => 1], ['organization_id' => test()->b->id]),
    'touch tenant column' => fn () => TenantProbe::query()->touch('organization_id'),
]);

it('confines builder increments and force deletes to the workspace', function () {
    expect(TenantProbe::query()->increment('amount', 5))->toBe(1)
        ->and(TenantProbe::query()->incrementEach(['amount' => 1]))->toBe(1)
        ->and(TenantProbe::query()->forceDelete())->toBe(1);

    expect(owners())->toBe([$this->b->id => 1]);
    bRowUntouched();
});

it('rejects quiet creates into another workspace', function (string $method) {
    expect(fn () => TenantProbe::{$method}(['organization_id' => $this->b->id, 'name' => 'x']))
        ->toThrow(TenantMismatch::class);
    expect(owners())->toBe([$this->a->id => 1, $this->b->id => 1]);
})->with(['createQuietly', 'forceCreateQuietly', 'forceCreate', 'create']);

it('fills the tenant column on quiet creates', function () {
    $probe = TenantProbe::createQuietly(['name' => 'quiet']);

    expect($probe->organization_id)->toBe($this->a->id)
        ->and(owners())->toBe([$this->a->id => 2, $this->b->id => 1]);
});

it('rejects saveOrIgnore into another workspace', function () {
    expect(fn () => (new TenantProbe(['organization_id' => $this->b->id, 'name' => 'x']))->saveOrIgnore())
        ->toThrow(TenantMismatch::class);
    expect(owners())->toBe([$this->a->id => 1, $this->b->id => 1]);
});

it('rejects quiet updates that move a row', function () {
    $probe = TenantProbe::where('name', 'a1')->sole();

    expect(fn () => $probe->updateQuietly(['organization_id' => $this->b->id]))->toThrow(TenantMismatch::class);

    $probe->refresh()->organization_id = $this->b->id;
    expect(fn () => $probe->saveQuietly())->toThrow(TenantMismatch::class);

    expect(owners())->toBe([$this->a->id => 1, $this->b->id => 1]);
});

it("refuses to save or delete another workspace's model instance", function () {
    $b = $this->bRow;

    expect(fn () => $b->update(['amount' => 0]))->toThrow(TenantMismatch::class)
        ->and(fn () => $b->updateQuietly(['amount' => 0]))->toThrow(TenantMismatch::class)
        ->and(fn () => $b->delete())->toThrow(TenantMismatch::class);

    $b->deleteQuietly();
    $b->refresh();
    $b->increment('amount', 5);

    bRowUntouched();
});

it('lets the owning workspace save and delete its own instances', function () {
    $a = TenantProbe::where('name', 'a1')->sole();
    $a->update(['amount' => 1]);
    $a->updateQuietly(['amount' => 2]);
    $a->increment('amount');

    expect($a->fresh()->amount)->toBe(3);

    $a->delete();
    expect(owners())->toBe([$this->b->id => 1]);
});

dataset('tenant column case variants', ['ORGANIZATION_ID', 'Organization_Id', 'Practice_Doctor_Id', 'tenant_probes.ORGANIZATION_ID']);

it('rejects case-variant tenant columns in builder updates', function (string $key) {
    $target = str_contains(strtolower($key), 'practice') ? $this->practice->id : $this->b->id;

    expect(fn () => TenantProbe::query()->update([$key => $target]))->toThrow(TenantMismatch::class)
        ->and(fn () => TenantProbe::query()->increment('amount', 1, [$key => $target]))->toThrow(TenantMismatch::class);

    expect(owners())->toBe([$this->a->id => 1, $this->b->id => 1]);
})->with('tenant column case variants');

it('rejects json-path updates of tenant columns', function (string $key) {
    expect(fn () => TenantProbe::query()->update([$key => 1]))->toThrow(TenantMismatch::class)
        ->and(fn () => Tenancy::system(fn () => TenantProbe::query()->update([$key => 1])))->toThrow(TenantMismatch::class);

    expect(owners())->toBe([$this->a->id => 1, $this->b->id => 1]);
})->with(['organization_id->x', 'tenant_probes.practice_doctor_id->a->b', 'ORGANIZATION_ID->x']);

it('rejects case-variant tenant columns in inserts and creates', function (string $key) {
    $target = str_contains(strtolower($key), 'practice') ? $this->practice->id : $this->b->id;
    $key = Str::afterLast($key, '.');

    expect(fn () => TenantProbe::insert(['id' => (string) Str::uuid7(), $key => $target, 'name' => 'x']))->toThrow(TenantMismatch::class)
        ->and(fn () => TenantProbe::upsert([[$key => $target, 'name' => 'x', 'amount' => 0]], ['organization_id', 'name'], ['amount']))->toThrow(TenantMismatch::class)
        ->and(fn () => TenantProbe::createQuietly([$key => $target, 'name' => 'x']))->toThrow(TenantMismatch::class)
        ->and(fn () => TenantProbe::forceCreate([$key => $target, 'name' => 'x']))->toThrow(TenantMismatch::class)
        ->and(fn () => Tenancy::system(fn () => TenantProbe::forceCreate(['organization_id' => $this->a->id, $key => $target, 'name' => 'x'])))
        ->toThrow(TenantMismatch::class);

    expect(owners())->toBe([$this->a->id => 1, $this->b->id => 1]);
})->with('tenant column case variants');

it('rejects case-variant tenant columns on instance save', function (string $key) {
    $target = str_contains(strtolower($key), 'practice') ? $this->practice->id : $this->b->id;
    $probe = TenantProbe::where('name', 'a1')->sole();
    $probe->setAttribute(Str::afterLast($key, '.'), $target);

    expect(fn () => $probe->save())->toThrow(TenantMismatch::class)
        ->and(fn () => $probe->saveQuietly())->toThrow(TenantMismatch::class);

    expect(owners())->toBe([$this->a->id => 1, $this->b->id => 1]);
})->with('tenant column case variants');

it('re-checks the tenant after creating listeners on saveOrIgnore', function () {
    TenantProbe::creating(fn (TenantProbe $probe) => $probe->organization_id = test()->b->id);

    expect(fn () => (new TenantProbe(['name' => 'x']))->saveOrIgnore())->toThrow(TenantMismatch::class)
        ->and(fn () => TenantProbe::create(['name' => 'y']))->toThrow(TenantMismatch::class);

    expect(owners())->toBe([$this->a->id => 1, $this->b->id => 1]);
});
