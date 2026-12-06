<?php

namespace App\Support\Database;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use RuntimeException;

/**
 * The only place engine-specific SQL may live.
 *
 * Every helper runs on the connection the migration's schema builder targets, or on the
 * named $connection for a migration that sets its own.
 */
final class Guards
{
    /** Require exactly one of organization_id / practice_doctor_id to be set. */
    public static function exactlyOneTenant(string $table, ?string $connection = null): void
    {
        self::identifier($table);
        $db = self::connection($connection);

        match ($db->getDriverName()) {
            'pgsql' => $db->statement(
                "ALTER TABLE {$table} ADD CONSTRAINT {$table}_one_tenant CHECK ((organization_id IS NULL) <> (practice_doctor_id IS NULL))"
            ),
            'sqlite' => self::createSqliteTriggers($db, $table),
            default => self::unsupported($db),
        };
    }

    public static function dropExactlyOneTenant(string $table, ?string $connection = null): void
    {
        self::identifier($table);
        $db = self::connection($connection);

        match ($db->getDriverName()) {
            'pgsql' => $db->statement("ALTER TABLE {$table} DROP CONSTRAINT {$table}_one_tenant"),
            'sqlite' => self::dropSqliteTriggers($db, $table),
            default => self::unsupported($db),
        };
    }

    /**
     * @param  list<string>  $columns
     * @param  string  $where  Trusted developer input, interpolated verbatim; never pass user data.
     */
    public static function partialUnique(string $table, string $name, array $columns, string $where, ?string $connection = null): void
    {
        self::identifier($table);
        self::identifier($name);
        array_map(self::identifier(...), $columns);

        $cols = implode(', ', $columns);

        self::connection($connection)->statement("CREATE UNIQUE INDEX {$name} ON {$table} ({$cols}) WHERE {$where}");
    }

    private static function createSqliteTriggers(Connection $db, string $table): void
    {
        foreach (['ins' => 'INSERT', 'upd' => 'UPDATE'] as $suffix => $event) {
            $db->statement(
                "CREATE TRIGGER {$table}_one_tenant_{$suffix} BEFORE {$event} ON {$table} BEGIN "
                ."SELECT RAISE(ABORT, 'exactly one tenant') WHERE (NEW.organization_id IS NULL) = (NEW.practice_doctor_id IS NULL); END"
            );
        }
    }

    private static function dropSqliteTriggers(Connection $db, string $table): void
    {
        $db->statement("DROP TRIGGER IF EXISTS {$table}_one_tenant_ins");
        $db->statement("DROP TRIGGER IF EXISTS {$table}_one_tenant_upd");
    }

    private static function connection(?string $name): Connection
    {
        return $name === null ? Schema::getConnection() : DB::connection($name);
    }

    private static function unsupported(Connection $db): never
    {
        throw new RuntimeException('Unsupported database driver: '.$db->getDriverName());
    }

    private static function identifier(string $value): void
    {
        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $value)) {
            throw new InvalidArgumentException("Invalid SQL identifier: {$value}");
        }
    }
}
