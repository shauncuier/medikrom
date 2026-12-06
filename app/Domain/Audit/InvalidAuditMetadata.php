<?php

namespace App\Domain\Audit;

use RuntimeException;

final class InvalidAuditMetadata extends RuntimeException
{
    public static function because(string $reason): self
    {
        return new self("Invalid audit metadata: {$reason}.");
    }
}
