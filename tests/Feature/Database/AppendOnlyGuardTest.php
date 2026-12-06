<?php

use App\Support\Database\Guards;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::create('append_probe', function ($table) {
        $table->increments('id');
        $table->string('action');
        $table->string('actor_user_id')->nullable();
        $table->text('metadata')->nullable();
    });

    Guards::appendOnly('append_probe', ['actor_user_id', 'metadata']);
    DB::table('append_probe')->insert(['id' => 1, 'action' => 'login', 'actor_user_id' => 'u1', 'metadata' => '{"a":1}']);
});

it('rejects deletes', function () {
    expect(fn () => DB::table('append_probe')->delete())->toThrow(QueryException::class, 'append-only');
    expect(DB::table('append_probe')->count())->toBe(1);
});

it('rejects updates to guarded columns', function () {
    expect(fn () => DB::table('append_probe')->update(['action' => 'logout']))->toThrow(QueryException::class, 'append-only');
});

it('allows erasing a nullable column to null', function () {
    DB::table('append_probe')->update(['actor_user_id' => null, 'metadata' => null]);

    expect(DB::table('append_probe')->first())->actor_user_id->toBeNull()->metadata->toBeNull();
});

it('rejects changing an erasable column to another value', function () {
    expect(fn () => DB::table('append_probe')->update(['actor_user_id' => 'u2']))->toThrow(QueryException::class, 'append-only');
});

it('rejects an erasure update that also changes another column', function () {
    expect(fn () => DB::table('append_probe')->update(['actor_user_id' => null, 'action' => 'logout']))
        ->toThrow(QueryException::class, 'append-only');
});

it('still allows inserts', function () {
    DB::table('append_probe')->insert(['action' => 'created']);

    expect(DB::table('append_probe')->count())->toBe(2);
});

it('removes the guard when dropped', function () {
    Guards::dropAppendOnly('append_probe');

    DB::table('append_probe')->update(['action' => 'logout']);
    DB::table('append_probe')->delete();

    expect(DB::table('append_probe')->count())->toBe(0);
});

it('rejects unsafe identifiers', function () {
    expect(fn () => Guards::appendOnly('bad name'))->toThrow(InvalidArgumentException::class);
    expect(fn () => Guards::appendOnly('append_probe', ['bad col']))->toThrow(InvalidArgumentException::class);
    expect(fn () => Guards::dropAppendOnly('x; --'))->toThrow(InvalidArgumentException::class);
});

it('throws on unsupported drivers', function () {
    $default = config('database.default');
    config([
        'database.connections.fake_mysql' => ['driver' => 'mysql', 'host' => 'localhost', 'database' => 'x', 'prefix' => ''],
        'database.default' => 'fake_mysql',
    ]);

    try {
        expect(fn () => Guards::appendOnly('append_probe'))->toThrow(RuntimeException::class);
        expect(fn () => Guards::dropAppendOnly('append_probe'))->toThrow(RuntimeException::class);
    } finally {
        config(['database.default' => $default]);
    }
});

it('rejects unknown erasable columns and missing tables', function () {
    expect(fn () => Guards::appendOnly('append_probe', ['typo']))->toThrow(InvalidArgumentException::class);
    expect(fn () => Guards::appendOnly('no_such_table'))->toThrow(InvalidArgumentException::class);
});

it('covers columns added later once the guard is re-applied', function () {
    Schema::table('append_probe', fn ($table) => $table->string('extra')->nullable());
    DB::table('append_probe')->update(['extra' => 'x']);

    Guards::dropAppendOnly('append_probe');
    Guards::appendOnly('append_probe', ['actor_user_id', 'metadata']);

    expect(fn () => DB::table('append_probe')->update(['extra' => 'y']))->toThrow(QueryException::class, 'append-only');
});

it('rejects changing another column when the erasable column is already null', function () {
    DB::table('append_probe')->update(['actor_user_id' => null]);

    expect(fn () => DB::table('append_probe')->update(['action' => 'logout']))->toThrow(QueryException::class, 'append-only');
});

it('allows a no-op erasure of an already-null column', function () {
    DB::table('append_probe')->update(['actor_user_id' => null]);
    DB::table('append_probe')->update(['actor_user_id' => null]);

    expect(DB::table('append_probe')->first()->actor_user_id)->toBeNull();
});
