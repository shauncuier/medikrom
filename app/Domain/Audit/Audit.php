<?php

namespace App\Domain\Audit;

use App\Domain\Tenancy\TenantContext;
use App\Domain\Tenancy\Workspace;
use App\Http\Middleware\AssignRequestId;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * The only writer of audit_logs. Writes on the default connection inside the caller's transaction, so a rolled-back action leaves no row.
 */
final class Audit
{
    /** Environments where bad metadata is a bug to surface; elsewhere it is dropped and logged. */
    private const STRICT_ENVIRONMENTS = ['local', 'testing', 'e2e'];

    /**
     * @param  array<array-key, mixed>  $metadata
     *
     * @throws InvalidAuditMetadata
     */
    public static function record(
        AuditAction $action,
        ?Model $entity = null,
        array $metadata = [],
        ?User $actor = null,
        ?Workspace $workspace = null,
    ): AuditLog {
        $workspace ??= app(TenantContext::class)->workspace();
        $request = app()->bound('request') ? request() : null;
        // A console or queue process gets a synthetic request (127.0.0.1); hashing that would mislead.
        $ip = app()->runningInConsole() && ! app()->runningUnitTests() ? null : $request?->ip();
        $requestId = $request?->headers->get(AssignRequestId::HEADER);

        return AuditLog::create([
            'action' => $action,
            'actor_user_id' => $actor?->getKey() ?? auth()->id(),
            ...($workspace === null ? [] : [$workspace->type->column() => $workspace->id]),
            'entity_type' => $entity === null ? null : self::entityType($entity),
            'entity_id' => $entity?->getKey(),
            'metadata' => self::metadata($action, $metadata),
            'ip_hash' => $ip === null ? null : hash_hmac('sha256', $ip, (string) config('app.key')),
            'request_id' => is_string($requestId) ? $requestId : null,
        ]);
    }

    private static function entityType(Model $entity): string
    {
        $alias = $entity->getMorphClass();

        return $alias === $entity::class ? class_basename($entity) : $alias;
    }

    /**
     * @param  array<array-key, mixed>  $metadata
     * @return array<string, int|bool|string|null>
     */
    private static function metadata(AuditAction $action, array $metadata): array
    {
        try {
            return AuditMetadata::validate($metadata);
        } catch (InvalidAuditMetadata $e) {
            if (app()->environment(self::STRICT_ENVIRONMENTS)) {
                throw $e;
            }
        }

        $kept = [];
        $rejected = [];

        foreach ($metadata as $key => $value) {
            try {
                $kept += AuditMetadata::validate([$key => $value]);
            } catch (InvalidAuditMetadata) {
                $rejected[] = (string) $key;
            }
        }

        if (count($kept) > AuditMetadata::MAX_KEYS) {
            $rejected = [...$rejected, ...array_keys(array_slice($kept, AuditMetadata::MAX_KEYS))];
            $kept = array_slice($kept, 0, AuditMetadata::MAX_KEYS);
        }

        // A rejected key may itself be a name: log only identifier-shaped keys, plus the count.
        $safeKeys = array_values(array_filter($rejected, fn (string $key) => preg_match('/^[a-z_]{1,40}$/', $key) === 1));

        Log::warning('audit.metadata_rejected', ['action' => $action->value, 'count' => count($rejected), 'keys' => $safeKeys]);

        return $kept;
    }
}
