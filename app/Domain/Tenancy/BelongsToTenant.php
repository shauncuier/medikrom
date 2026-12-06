<?php

namespace App\Domain\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Create/update checks live in perform* overrides rather than model events so that the
 * *Quietly() variants, which run without events, cannot skip them.
 *
 * @mixin Model
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        // SoftDeletes also overrides performDeleteOnModel(), so deletes are checked here;
        // deleteQuietly() skips this but TenantBuilder still confines the DELETE to the workspace.
        static::deleting(function (self $model): void {
            $model->assertOwnedByContext();
        });
    }

    /**
     * @param  QueryBuilder  $query
     * @return TenantBuilder<*>
     */
    public function newEloquentBuilder($query): TenantBuilder
    {
        return new TenantBuilder($query);
    }

    public function assertOwnedByContext(): void
    {
        $context = app(TenantContext::class);

        if ($context->inSystemMode()) {
            return;
        }

        $workspace = $context->requireWorkspace(static::class);

        if ($this->getOriginal($workspace->type->column()) !== $workspace->id) {
            throw TenantMismatch::foreignRow(static::class, $workspace);
        }
    }

    /** @param  Builder<static>  $query */
    protected function performInsert(Builder $query): bool
    {
        $this->forceFill($this->ownedTenantColumns());

        return parent::performInsert($query);
    }

    /**
     * @param  Builder<static>  $query
     * @param  array<array-key, mixed>|string|null  $uniqueBy
     */
    protected function performInsertOrIgnore(Builder $query, array|string|null $uniqueBy): bool
    {
        $this->forceFill($this->ownedTenantColumns());

        return parent::performInsertOrIgnore($query, $uniqueBy);
    }

    /** @param  Builder<static>  $query */
    protected function performUpdate(Builder $query): bool
    {
        if ($this->isDirty(TenantBuilder::TENANT_COLUMNS)) {
            throw TenantMismatch::immutable(static::class);
        }

        $this->assertOwnedByContext();

        return parent::performUpdate($query);
    }

    /** @return array<array-key, mixed> */
    private function ownedTenantColumns(): array
    {
        return TenantBuilder::ownRow($this->only(TenantBuilder::TENANT_COLUMNS), static::class);
    }
}
