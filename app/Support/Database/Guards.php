<?php

namespace App\Support\Database;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * The only place engine-specific SQL may live.
 */
final class Guards
{
    /** Require exactly one of organization_id / practice_doctor_id to be set. */
    public static function exactlyOneTenant(string $table): void
    {
        self::identifier($table);

        match (self::driver()) {
            'pgsql' => DB::statement(
                "ALTER TABLE {$table} ADD CONSTRAINT {$table}_one_tenant CHECK ((organization_id IS NULL) <> (practice_doctor_id IS NULL))"
            ),
            'sqlite' => self::createSqliteTriggers($table),
            default => self::unsupported(),
        };
    }

    public static function dropExactlyOneTenant(string $table): void
    {
        self::identifier($table);

        match (self::driver()) {
            'pgsql' => DB::statement("ALTER TABLE {$table} DROP CONSTRAINT {$table}_one_tenant"),
            'sqlite' => self::dropSqliteTriggers($table),
            default => self::unsupported(),
        };
    }

    /**
     * @param  list<string>  $columns
     * @param  string  $where  Trusted developer input, interpolated verbatim; never pass user data.
     */
    public static function partialUnique(string $table, string $name, array $columns, string $where): void
    {
        self::identifier($table);
        self::identifier($name);
        array_map(self::identifier(...), $columns);

        $cols = implode(', ', $columns);

        DB::statement("CREATE UNIQUE INDEX {$name} ON {$table} ({$cols}) WHERE {$where}");
    }

    private static function createSqliteTriggers(string $table): void
    {
        foreach (['ins' => 'INSERT', 'upd' => 'UPDATE'] as $suffix => $event) {
            DB::statement(
                "CREATE TRIGGER {$table}_one_tenant_{$suffix} BEFORE {$event} ON {$table} BEGIN "
                ."SELECT RAISE(ABORT, 'exactly one tenant') WHERE (NEW.organization_id IS NULL) = (NEW.practice_doctor_id IS NULL); END"
            );
        }
    }

    private static function dropSqliteTriggers(string $table): void
    {
        DB::statement("DROP TRIGGER IF EXISTS {$table}_one_tenant_ins");
        DB::statement("DROP TRIGGER IF EXISTS {$table}_one_tenant_upd");
    }

    private static function driver(): string
    {
        return DB::connection()->getDriverName();
    }

    private static function unsupported(): never
    {
        throw new RuntimeException('Unsupported database driver: '.self::driver());
    }

    private static function identifier(string $value): void
    {
        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $value)) {
            throw new InvalidArgumentException("Invalid SQL identifier: {$value}");
        }
    }
}
