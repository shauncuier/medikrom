<?php

namespace App\Domain\Audit;

use App\Domain\Tenancy\Workspace;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only platform log. Deliberately not BelongsToTenant: rows may belong to no workspace,
 * so read it only through Tenancy::system(). created_at is fillable only for tests and backfills;
 * Audit::record is the only intended writer.
 *
 * @property string $id
 * @property AuditAction $action
 * @property string|null $actor_user_id
 * @property string|null $organization_id
 * @property string|null $practice_doctor_id
 * @property string|null $entity_type
 * @property string|null $entity_id
 * @property array<string, int|bool|string|null> $metadata
 * @property string|null $ip_hash
 * @property string|null $request_id
 * @property CarbonInterface $created_at
 */
#[Fillable(['action', 'actor_user_id', 'organization_id', 'practice_doctor_id', 'entity_type', 'entity_id', 'metadata', 'ip_hash', 'request_id', 'created_at'])]
class AuditLog extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'action' => AuditAction::class,
            'metadata' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForAction(Builder $query, AuditAction $action): Builder
    {
        return $query->where('action', $action->value);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForActor(Builder $query, string $userId): Builder
    {
        return $query->where('actor_user_id', $userId);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForWorkspace(Builder $query, Workspace $workspace): Builder
    {
        return $query->where($workspace->type->column(), $workspace->id);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForEntity(Builder $query, string $type, string $id): Builder
    {
        return $query->where('entity_type', $type)->where('entity_id', $id);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeBetween(Builder $query, CarbonInterface $from, CarbonInterface $to): Builder
    {
        return $query->whereBetween('created_at', [$from, $to]);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeLatestFirst(Builder $query): Builder
    {
        // The id is only a tie-break: UUID v7 is not monotonic within a millisecond, and created_at has second precision.
        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /** @param  array<array-key, mixed>  $options */
    public function save(array $options = []): bool
    {
        if ($this->exists) {
            throw ImmutableAuditLog::forOperation('save');
        }

        return parent::save($options);
    }

    public function delete(): never
    {
        throw ImmutableAuditLog::forOperation('delete');
    }

    public function forceDelete(): never
    {
        throw ImmutableAuditLog::forOperation('forceDelete');
    }

    /**
     * @param  \Illuminate\Database\Query\Builder  $query
     * @return AuditBuilder<*>
     */
    public function newEloquentBuilder($query): AuditBuilder
    {
        return new AuditBuilder($query);
    }
}
