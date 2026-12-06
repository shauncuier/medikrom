<?php

namespace App\Domain\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Eloquent builder for tenant-owned models. Every write path is either confined to the
 * current workspace, checked row by row, or refused outside Tenancy::system().
 *
 * @template TModel of Model
 *
 * @extends Builder<TModel>
 */
class TenantBuilder extends Builder
{
    public const TENANT_COLUMNS = ['organization_id', 'practice_doctor_id'];

    /**
     * Fill the row's tenant column from the context, rejecting rows owned by another workspace.
     *
     * @param  array<array-key, mixed>  $row
     * @return array<array-key, mixed>
     */
    public static function ownRow(array $row, string $model): array
    {
        self::assertCanonicalTenantKeys(array_keys($row), $model);

        $context = app(TenantContext::class);

        if ($context->inSystemMode()) {
            if (blank($row['organization_id'] ?? null) && blank($row['practice_doctor_id'] ?? null)) {
                throw MissingTenantContext::unownedRow($model);
            }

            return $row;
        }

        $workspace = $context->requireWorkspace($model);
        $column = $workspace->type->column();
        $other = $workspace->type === WorkspaceType::Organization ? 'practice_doctor_id' : 'organization_id';

        if (filled($row[$other] ?? null) || (filled($row[$column] ?? null) && $row[$column] !== $workspace->id)) {
            throw TenantMismatch::foreignRow($model, $workspace);
        }

        return [...$row, $column => $workspace->id, $other => null];
    }

    /**
     * SQLite resolves identifiers case-insensitively, so ORGANIZATION_ID must be treated as organization_id.
     */
    public static function isTenantColumn(mixed $column): bool
    {
        // `organization_id->path` is a JSON update of the tenant column itself.
        return is_string($column) && in_array(strtolower(Str::afterLast(Str::before($column, '->'), '.')), self::TENANT_COLUMNS, true);
    }

    /** @param  iterable<array-key, mixed>  $columns */
    public static function assertNoTenantColumns(iterable $columns, string $model): void
    {
        foreach ($columns as $column) {
            if (self::isTenantColumn($column)) {
                throw TenantMismatch::immutable($model);
            }
        }
    }

    /**
     * Only the exact lower-case names are checked against the context; any other spelling is refused.
     *
     * @param  iterable<array-key, mixed>  $columns
     */
    public static function assertCanonicalTenantKeys(iterable $columns, string $model): void
    {
        foreach ($columns as $column) {
            if (self::isTenantColumn($column) && ! in_array($column, self::TENANT_COLUMNS, true)) {
                throw TenantMismatch::aliasedColumn($model, (string) $column);
            }
        }
    }

    /** @param  array<array-key, mixed>  $values */
    public function insert(array $values): bool
    {
        return $this->toBase()->insert($this->ownRows($values));
    }

    /** @param  array<array-key, mixed>  $values */
    public function insertOrIgnore(array $values): int
    {
        return $this->toBase()->insertOrIgnore($this->ownRows($values));
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @param  non-empty-array<non-empty-string>  $returning
     * @param  non-empty-string|non-empty-array<non-empty-string>|null  $uniqueBy
     * @return Collection<int, mixed>
     */
    public function insertOrIgnoreReturning(array $values, array $returning = ['*'], array|string|null $uniqueBy = null): Collection
    {
        return $this->toBase()->insertOrIgnoreReturning($this->ownRows($values), $returning, $uniqueBy);
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @param  string|null  $sequence
     */
    public function insertGetId(array $values, $sequence = null): int
    {
        return $this->toBase()->insertGetId(self::ownRow($values, $this->modelClass()), $sequence);
    }

    /**
     * @param  array<array-key, mixed>  $columns
     * @param  mixed  $query
     */
    public function insertUsing(array $columns, $query): int
    {
        $this->refuseOutsideSystemMode(__FUNCTION__);

        return $this->toBase()->insertUsing($columns, $query);
    }

    /**
     * @param  array<array-key, mixed>  $columns
     * @param  mixed  $query
     */
    public function insertOrIgnoreUsing(array $columns, $query): int
    {
        $this->refuseOutsideSystemMode(__FUNCTION__);

        return $this->toBase()->insertOrIgnoreUsing($columns, $query);
    }

    /**
     * @param  array<array-key, mixed>  $attributes
     * @param  array<array-key, mixed>|callable  $values
     */
    public function updateOrInsert(array $attributes, array|callable $values = []): bool
    {
        $this->refuseOutsideSystemMode(__FUNCTION__);

        return $this->toBase()->updateOrInsert($attributes, $values);
    }

    /** @param  array<array-key, mixed>  $values */
    public function updateFrom(array $values): int
    {
        $this->refuseOutsideSystemMode(__FUNCTION__);

        return $this->toBase()->updateFrom($values);
    }

    public function truncate(): void
    {
        $this->refuseOutsideSystemMode(__FUNCTION__);

        $this->toBase()->truncate();
    }

    /** @param  array<array-key, mixed>  $values */
    public function update(array $values)
    {
        self::assertNoTenantColumns(array_keys($values), $this->modelClass());

        $this->confine();

        return parent::update($values);
    }

    /**
     * A row whose unique key collides with another workspace's row would be overwritten by
     * ON CONFLICT DO UPDATE, which ignores WHERE clauses. Requiring the tenant column in the
     * conflict target makes such a collision a constraint violation instead.
     *
     * @param  array<array-key, mixed>  $values
     * @param  array<array-key, mixed>|string  $uniqueBy
     * @param  array<array-key, mixed>|null  $update
     */
    public function upsert(array $values, $uniqueBy, $update = null)
    {
        if ($values === []) {
            return 0;
        }

        $rows = $this->ownRows($values);
        $update ??= array_values(array_diff(array_keys($rows[0]), self::TENANT_COLUMNS));

        self::assertNoTenantColumns([...array_keys($update), ...array_values($update)], $this->modelClass());

        $context = app(TenantContext::class);

        if (! $context->inSystemMode()) {
            $column = $context->requireWorkspace($this->modelClass())->type->column();

            if (! in_array($column, (array) $uniqueBy, true)) {
                throw TenantMismatch::unconfinedWrite($this->modelClass(), __FUNCTION__);
            }
        }

        return parent::upsert($rows, $uniqueBy, $update);
    }

    public function delete()
    {
        $this->confine();

        return parent::delete();
    }

    public function forceDelete()
    {
        $this->confine();

        return parent::forceDelete();
    }

    /** @param  array<array-key, mixed>|string|null  $column */
    public function touch($column = null)
    {
        self::assertNoTenantColumns((array) $column, $this->modelClass());

        $this->confine();

        return parent::touch($column);
    }

    /** @param  array<array-key, mixed>  $extra */
    public function increment($column, $amount = 1, array $extra = [])
    {
        self::assertNoTenantColumns([$column, ...array_keys($extra)], $this->modelClass());

        $this->confine();

        return parent::increment($column, $amount, $extra);
    }

    /** @param  array<array-key, mixed>  $extra */
    public function decrement($column, $amount = 1, array $extra = [])
    {
        self::assertNoTenantColumns([$column, ...array_keys($extra)], $this->modelClass());

        $this->confine();

        return parent::decrement($column, $amount, $extra);
    }

    /**
     * @param  array<string, float|int|numeric-string>  $columns
     * @param  array<string, mixed>  $extra
     */
    public function incrementEach(array $columns, array $extra = [])
    {
        self::assertNoTenantColumns([...array_keys($columns), ...array_keys($extra)], $this->modelClass());

        $this->confine();

        return parent::incrementEach($columns, $extra);
    }

    /**
     * @param  array<string, float|int|numeric-string>  $columns
     * @param  array<string, mixed>  $extra
     */
    public function decrementEach(array $columns, array $extra = [])
    {
        self::assertNoTenantColumns([...array_keys($columns), ...array_keys($extra)], $this->modelClass());

        $this->confine();

        return parent::decrementEach($columns, $extra);
    }

    /**
     * Writes issued from model instances use newModelQuery(), which skips global scopes;
     * constrain them to the workspace directly so they can never touch another tenant's rows.
     */
    private function confine(): void
    {
        $context = app(TenantContext::class);

        if (! $context->inSystemMode()) {
            $workspace = $context->requireWorkspace($this->modelClass());
            $this->query->where($this->model->qualifyColumn($workspace->type->column()), $workspace->id);
        }
    }

    private function refuseOutsideSystemMode(string $method): void
    {
        if (! app(TenantContext::class)->inSystemMode()) {
            throw TenantMismatch::unconfinedWrite($this->modelClass(), $method);
        }
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return list<array<array-key, mixed>>
     */
    private function ownRows(array $values): array
    {
        if ($values === []) {
            return [];
        }

        $rows = is_array(reset($values)) ? array_values($values) : [$values];

        return array_map(fn (mixed $row) => self::ownRow((array) $row, $this->modelClass()), $rows);
    }

    private function modelClass(): string
    {
        return $this->model::class;
    }
}
