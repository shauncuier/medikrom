<?php

namespace App\Domain\Tenancy;

use RuntimeException;

final class TenantMismatch extends RuntimeException
{
    public static function foreignRow(string $model, Workspace $workspace): self
    {
        return new self("Refusing to write a [{$model}] row that does not belong to workspace [{$workspace}].");
    }

    public static function immutable(string $model): self
    {
        return new self("The tenant columns of [{$model}] cannot be changed.");
    }

    public static function unconfinedWrite(string $model, string $method): self
    {
        return new self("[{$model}]::{$method}() cannot be confined to the current workspace; run it inside Tenancy::system().");
    }

    public static function aliasedColumn(string $model, string $column): self
    {
        return new self("Refusing [{$model}] write using non-canonical tenant column [{$column}].");
    }
}
