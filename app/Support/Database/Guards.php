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

    /**
     * Forbid deletes and updates on a table. Columns in $nullableOnErasure may only be set to NULL,
     * and only if every other column is unchanged (so an erasure cannot also rewrite history).
     *
     * The column list is frozen at call time: any migration that alters the table must call
     * dropAppendOnly() first and appendOnly() again afterwards, or new columns stay unguarded.
     *
     * @param  list<string>  $nullableOnErasure
     */
    public static function appendOnly(string $table, array $nullableOnErasure = [], ?string $connection = null): void
    {
        self::identifier($table);
        array_map(self::identifier(...), $nullableOnErasure);
        $db = self::connection($connection);
        $driver = $db->getDriverName();

        if (! in_array($driver, ['pgsql', 'sqlite'], true)) {
            self::unsupported($db);
        }

        $columns = $db->getSchemaBuilder()->getColumnListing($table);
        array_map(self::identifier(...), $columns);

        if ($columns === []) {
            throw new InvalidArgumentException("Table not found: {$table}");
        }

        if ($unknown = array_diff($nullableOnErasure, $columns)) {
            throw new InvalidArgumentException("Unknown columns on {$table}: ".implode(', ', $unknown));
        }

        $locked = array_values(array_diff($columns, $nullableOnErasure));

        if ($driver === 'sqlite') {
            $unchanged = array_map(fn (string $c) => "NEW.{$c} IS OLD.{$c}", $locked);
            $erasable = array_map(fn (string $c) => "(NEW.{$c} IS OLD.{$c} OR NEW.{$c} IS NULL)", $nullableOnErasure);
            $allowed = implode(' AND ', [...$unchanged, ...$erasable]) ?: '1';

            $db->statement("CREATE TRIGGER {$table}_no_delete BEFORE DELETE ON {$table} BEGIN SELECT RAISE(ABORT, 'append-only'); END");
            $db->statement("CREATE TRIGGER {$table}_no_update BEFORE UPDATE ON {$table} WHEN NOT ({$allowed}) BEGIN SELECT RAISE(ABORT, 'append-only'); END");

            return;
        }

        $unchanged = array_map(fn (string $c) => "NEW.{$c}::text IS NOT DISTINCT FROM OLD.{$c}::text", $locked);
        $erasable = array_map(fn (string $c) => "(NEW.{$c}::text IS NOT DISTINCT FROM OLD.{$c}::text OR NEW.{$c} IS NULL)", $nullableOnErasure);
        $allowed = implode(' AND ', [...$unchanged, ...$erasable]) ?: 'TRUE';

        $db->statement(
            "CREATE FUNCTION {$table}_append_only() RETURNS trigger LANGUAGE plpgsql AS \$\$ BEGIN "
            ."IF TG_OP IN ('DELETE', 'TRUNCATE') THEN RAISE EXCEPTION 'append-only'; END IF; "
            ."IF NOT ({$allowed}) THEN RAISE EXCEPTION 'append-only'; END IF; RETURN NEW; END; \$\$"
        );
        $db->statement("CREATE TRIGGER {$table}_append_only BEFORE UPDATE OR DELETE ON {$table} FOR EACH ROW EXECUTE FUNCTION {$table}_append_only()");
        $db->statement("CREATE TRIGGER {$table}_append_only_truncate BEFORE TRUNCATE ON {$table} FOR EACH STATEMENT EXECUTE FUNCTION {$table}_append_only()");
    }

    public static function dropAppendOnly(string $table, ?string $connection = null): void
    {
        self::identifier($table);
        $db = self::connection($connection);

        match ($db->getDriverName()) {
            'pgsql' => self::dropPgsqlAppendOnly($db, $table),
            'sqlite' => self::dropSqliteAppendOnly($db, $table),
            default => self::unsupported($db),
        };
    }

    private static function dropPgsqlAppendOnly(Connection $db, string $table): void
    {
        $db->statement("DROP TRIGGER IF EXISTS {$table}_append_only_truncate ON {$table}");
        $db->statement("DROP TRIGGER IF EXISTS {$table}_append_only ON {$table}");
        $db->statement("DROP FUNCTION IF EXISTS {$table}_append_only()");
    }

    private static function dropSqliteAppendOnly(Connection $db, string $table): void
    {
        $db->statement("DROP TRIGGER IF EXISTS {$table}_no_delete");
        $db->statement("DROP TRIGGER IF EXISTS {$table}_no_update");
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
