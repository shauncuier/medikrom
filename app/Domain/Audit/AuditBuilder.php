<?php

namespace App\Domain\Audit;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent builder for append-only models: inserts pass through, every other write is refused.
 * The database trigger remains the backstop for writes that bypass Eloquent.
 *
 * @template TModel of Model
 *
 * @extends Builder<TModel>
 */
class AuditBuilder extends Builder
{
    /** @param  array<array-key, mixed>  $values */
    public function update(array $values)
    {
        throw ImmutableAuditLog::forOperation(__FUNCTION__);
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @param  array<array-key, mixed>|string  $uniqueBy
     * @param  array<array-key, mixed>|null  $update
     */
    public function upsert(array $values, $uniqueBy, $update = null)
    {
        throw ImmutableAuditLog::forOperation(__FUNCTION__);
    }

    /** @param  array<array-key, mixed>  $values */
    public function updateFrom(array $values): never
    {
        throw ImmutableAuditLog::forOperation(__FUNCTION__);
    }

    /**
     * @param  array<array-key, mixed>  $attributes
     * @param  array<array-key, mixed>|callable  $values
     */
    public function updateOrInsert(array $attributes, array|callable $values = []): never
    {
        throw ImmutableAuditLog::forOperation(__FUNCTION__);
    }

    /** @param  array<array-key, mixed>|string|null  $column */
    public function touch($column = null)
    {
        throw ImmutableAuditLog::forOperation(__FUNCTION__);
    }

    /** @param  array<array-key, mixed>  $extra */
    public function increment($column, $amount = 1, array $extra = [])
    {
        throw ImmutableAuditLog::forOperation(__FUNCTION__);
    }

    /** @param  array<array-key, mixed>  $extra */
    public function decrement($column, $amount = 1, array $extra = [])
    {
        throw ImmutableAuditLog::forOperation(__FUNCTION__);
    }

    /**
     * @param  array<string, float|int|numeric-string>  $columns
     * @param  array<string, mixed>  $extra
     */
    public function incrementEach(array $columns, array $extra = [])
    {
        throw ImmutableAuditLog::forOperation(__FUNCTION__);
    }

    /**
     * @param  array<string, float|int|numeric-string>  $columns
     * @param  array<string, mixed>  $extra
     */
    public function decrementEach(array $columns, array $extra = [])
    {
        throw ImmutableAuditLog::forOperation(__FUNCTION__);
    }

    public function delete()
    {
        throw ImmutableAuditLog::forOperation(__FUNCTION__);
    }

    public function forceDelete()
    {
        throw ImmutableAuditLog::forOperation(__FUNCTION__);
    }

    public function truncate(): void
    {
        throw ImmutableAuditLog::forOperation(__FUNCTION__);
    }
}
