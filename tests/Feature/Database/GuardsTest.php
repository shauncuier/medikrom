<?php

use App\Support\Database\Guards;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::create('guard_probe', function ($table) {
        $table->increments('id');
        $table->string('organization_id')->nullable();
        $table->string('practice_doctor_id')->nullable();
        $table->string('status')->nullable();
        $table->integer('slot')->nullable();
    });
});

it('rejects rows with zero or two tenants', function () {
    Guards::exactlyOneTenant('guard_probe');

    expect(fn () => DB::table('guard_probe')->insert(['organization_id' => null, 'practice_doctor_id' => null]))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('guard_probe')->insert(['organization_id' => 'a', 'practice_doctor_id' => 'b']))
        ->toThrow(QueryException::class);

    DB::table('guard_probe')->insert(['organization_id' => 'a', 'practice_doctor_id' => null]);
    expect(DB::table('guard_probe')->count())->toBe(1);
});

it('rejects updates that leave zero or two tenants', function () {
    Guards::exactlyOneTenant('guard_probe');
    DB::table('guard_probe')->insert(['organization_id' => 'a', 'practice_doctor_id' => null]);

    expect(fn () => DB::table('guard_probe')->update(['practice_doctor_id' => 'b']))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('guard_probe')->update(['organization_id' => null]))
        ->toThrow(QueryException::class);
});

it('allows zero-tenant rows again after dropping the guard', function () {
    Guards::exactlyOneTenant('guard_probe');
    Guards::dropExactlyOneTenant('guard_probe');

    DB::table('guard_probe')->insert(['organization_id' => null, 'practice_doctor_id' => null]);
    expect(DB::table('guard_probe')->count())->toBe(1);
});

it('enforces uniqueness only where the condition holds', function () {
    Guards::partialUnique('guard_probe', 'guard_probe_active_slot', ['slot'], "status = 'ACTIVE'");

    DB::table('guard_probe')->insert(['status' => 'CANCELLED', 'slot' => 1]);
    DB::table('guard_probe')->insert(['status' => 'CANCELLED', 'slot' => 1]);
    expect(DB::table('guard_probe')->count())->toBe(2);

    DB::table('guard_probe')->insert(['status' => 'ACTIVE', 'slot' => 1]);
    expect(DB::table('guard_probe')->count())->toBe(3);

    expect(fn () => DB::table('guard_probe')->insert(['status' => 'ACTIVE', 'slot' => 1]))
        ->toThrow(QueryException::class);
});

it('rejects unsafe identifiers', function () {
    expect(fn () => Guards::exactlyOneTenant('x; DROP TABLE users'))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => Guards::dropExactlyOneTenant('bad-name'))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => Guards::partialUnique('guard_probe', 'ok_name', ['slot; --'], '1=1'))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => Guards::partialUnique('guard_probe', 'bad name', ['slot'], '1=1'))
        ->toThrow(InvalidArgumentException::class);
});

it('throws on unsupported drivers', function () {
    $default = config('database.default');
    config([
        'database.connections.fake_mysql' => ['driver' => 'mysql', 'host' => 'localhost', 'database' => 'x', 'prefix' => ''],
        'database.default' => 'fake_mysql',
    ]);

    try {
        expect(fn () => Guards::exactlyOneTenant('guard_probe'))->toThrow(RuntimeException::class);
        expect(fn () => Guards::dropExactlyOneTenant('guard_probe'))->toThrow(RuntimeException::class);
    } finally {
        config(['database.default' => $default]);
    }
});

it('guards the connection it is given, not the default one', function () {
    config(['database.connections.side' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true]]);
    Schema::connection('side')->create('guard_probe', function ($table) {
        $table->increments('id');
        $table->string('organization_id')->nullable();
        $table->string('practice_doctor_id')->nullable();
    });

    Guards::exactlyOneTenant('guard_probe', 'side');

    expect(fn () => DB::connection('side')->table('guard_probe')->insert(['organization_id' => null, 'practice_doctor_id' => null]))
        ->toThrow(QueryException::class);

    DB::table('guard_probe')->insert(['organization_id' => null, 'practice_doctor_id' => null]);
    expect(DB::table('guard_probe')->count())->toBe(1);

    Guards::dropExactlyOneTenant('guard_probe', 'side');
    DB::connection('side')->table('guard_probe')->insert(['organization_id' => null, 'practice_doctor_id' => null]);
    expect(DB::connection('side')->table('guard_probe')->count())->toBe(1);
});
