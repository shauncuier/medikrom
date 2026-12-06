<?php

use App\Domain\Doctors\PracticeRole;
use App\Domain\Organizations\OrganizationRole;
use App\Domain\Tenancy\MissingTenantContext;
use App\Domain\Tenancy\Permission;
use App\Domain\Tenancy\Tenancy;
use App\Domain\Tenancy\TenantContext;
use App\Domain\Tenancy\TenantMismatch;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceType;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\Fixtures\TenantProbe;

beforeEach(function () {
    TenantProbe::migrate();

    $this->a = new Workspace(WorkspaceType::Organization, (string) Str::uuid7());
    $this->b = new Workspace(WorkspaceType::Organization, (string) Str::uuid7());
    $this->practice = new Workspace(WorkspaceType::Practice, (string) Str::uuid7());

    Tenancy::system(function () {
        TenantProbe::create(['organization_id' => $this->a->id, 'name' => 'a1', 'amount' => 10]);
        TenantProbe::create(['organization_id' => $this->a->id, 'name' => 'a2', 'amount' => 5]);
        TenantProbe::create(['organization_id' => $this->b->id, 'name' => 'b1', 'amount' => 100]);
        TenantProbe::create(['practice_doctor_id' => $this->practice->id, 'name' => 'p1', 'amount' => 1000]);
    });
});

function enter(Workspace $workspace): TenantContext
{
    $context = app(TenantContext::class);
    $context->set($workspace, $workspace->type === WorkspaceType::Practice ? PracticeRole::Owner : OrganizationRole::Owner);

    return $context;
}

it('only reads rows of the current workspace', function () {
    enter($this->a);

    expect(TenantProbe::pluck('name')->sort()->values()->all())->toBe(['a1', 'a2'])
        ->and(TenantProbe::count())->toBe(2)
        ->and(TenantProbe::where('name', 'b1')->exists())->toBeFalse()
        ->and(TenantProbe::where('name', 'a1')->exists())->toBeTrue()
        ->and((int) TenantProbe::sum('amount'))->toBe(15);

    enter($this->practice);

    expect(TenantProbe::pluck('name')->all())->toBe(['p1'])
        ->and((int) TenantProbe::sum('amount'))->toBe(1000);
});

it("cannot update or delete another workspace's rows", function () {
    enter($this->a);

    expect(TenantProbe::query()->where('name', 'b1')->update(['amount' => 0]))->toBe(0)
        ->and(TenantProbe::query()->where('name', 'b1')->delete())->toBe(0)
        ->and(TenantProbe::query()->update(['amount' => 1]))->toBe(2);

    expect(TenantProbe::query()->delete())->toBe(2);

    $b = Tenancy::system(fn () => TenantProbe::where('name', 'b1')->sole());
    expect($b->amount)->toBe(100)
        ->and(Tenancy::system(fn () => TenantProbe::count()))->toBe(2);
});

it('fills the tenant column on create', function () {
    enter($this->a);

    $probe = TenantProbe::create(['name' => 'new']);

    expect($probe->organization_id)->toBe($this->a->id)
        ->and($probe->practice_doctor_id)->toBeNull()
        ->and(TenantProbe::count())->toBe(3);

    enter($this->practice);

    expect(TenantProbe::create(['name' => 'new'])->practice_doctor_id)->toBe($this->practice->id);
});

it('rejects creating a row for another workspace', function () {
    enter($this->a);

    expect(fn () => TenantProbe::create(['organization_id' => $this->b->id, 'name' => 'x']))
        ->toThrow(TenantMismatch::class);
    expect(fn () => TenantProbe::create(['practice_doctor_id' => $this->practice->id, 'name' => 'x']))
        ->toThrow(TenantMismatch::class);
    expect(Tenancy::system(fn () => TenantProbe::where('name', 'x')->exists()))->toBeFalse();
});

it('rejects changing tenant columns on update', function () {
    enter($this->a);
    $probe = TenantProbe::where('name', 'a1')->sole();

    expect(fn () => $probe->update(['organization_id' => $this->b->id]))->toThrow(TenantMismatch::class);

    $probe->refresh();
    expect(fn () => $probe->update(['practice_doctor_id' => $this->practice->id]))->toThrow(TenantMismatch::class);

    $probe->refresh();
    expect(fn () => Tenancy::system(fn () => $probe->update(['organization_id' => $this->b->id])))
        ->toThrow(TenantMismatch::class);

    expect(TenantProbe::where('name', 'a1')->exists())->toBeTrue();
});

it('throws without a tenant context', function () {
    expect(fn () => TenantProbe::count())->toThrow(MissingTenantContext::class)
        ->and(fn () => TenantProbe::all())->toThrow(MissingTenantContext::class)
        ->and(fn () => TenantProbe::query()->update(['amount' => 0]))->toThrow(MissingTenantContext::class)
        ->and(fn () => TenantProbe::query()->delete())->toThrow(MissingTenantContext::class)
        ->and(fn () => TenantProbe::create(['name' => 'x']))->toThrow(MissingTenantContext::class)
        ->and(fn () => app(TenantContext::class)->requireWorkspace())->toThrow(MissingTenantContext::class);
});

it('requires the tenant column to be set when creating in system mode', function () {
    expect(fn () => Tenancy::system(fn () => TenantProbe::create(['name' => 'orphan'])))
        ->toThrow(MissingTenantContext::class);
});

it('restores system mode after an exception', function () {
    expect(fn () => Tenancy::system(fn () => throw new RuntimeException('boom')))->toThrow(RuntimeException::class);
    expect(app(TenantContext::class)->inSystemMode())->toBeFalse();
    expect(fn () => TenantProbe::count())->toThrow(MissingTenantContext::class);
});

it('keeps the outer system mode on through nested calls', function () {
    $context = app(TenantContext::class);

    $inner = Tenancy::system(function () use ($context) {
        Tenancy::system(fn () => null);

        return [$context->inSystemMode(), TenantProbe::count()];
    });

    expect($inner)->toBe([true, 4])
        ->and($context->inSystemMode())->toBeFalse();
});

it('logs the caller when entering system mode', function () {
    Log::spy();

    expect(Tenancy::system(fn () => 'done'))->toBe('done');

    Log::shouldHaveReceived('info')->once()->withArgs(
        fn (string $message, array $context) => $message === 'tenancy.system' && filled($context['caller'] ?? null)
    );
});

it('exposes the role and its permissions', function () {
    $context = app(TenantContext::class);

    expect($context->workspace())->toBeNull()
        ->and($context->role())->toBeNull()
        ->and($context->permissions())->toBe([])
        ->and($context->can(Permission::PatientRead))->toBeFalse();

    $context->set($this->a, OrganizationRole::Accountant);

    expect($context->workspace())->toBe($this->a)
        ->and($context->requireWorkspace())->toBe($this->a)
        ->and($context->role())->toBe(OrganizationRole::Accountant)
        ->and($context->can(Permission::InvoiceRead))->toBeTrue()
        ->and($context->can(Permission::PatientRead))->toBeFalse();

    $context->clear();

    expect($context->workspace())->toBeNull()
        ->and($context->role())->toBeNull();
});

it('is scoped so it resets between requests and jobs', function () {
    enter($this->a);

    app()->forgetScopedInstances();

    expect(app(TenantContext::class)->workspace())->toBeNull();
});
