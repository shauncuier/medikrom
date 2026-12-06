<?php

namespace App\Domain\Audit;

use RuntimeException;

final class ImmutableAuditLog extends RuntimeException
{
    public static function forOperation(string $operation): self
    {
        return new self("Audit log rows are append-only; [{$operation}] is not allowed.");
    }
}
