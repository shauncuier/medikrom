<?php

namespace App\Domain\Tenancy;

use RuntimeException;

final class TenantMismatch extends RuntimeException
{
    public static function onCreate(string $model, Workspace $workspace): self
    {
        return new self("Refusing to create [{$model}] for a workspace other than [{$workspace}].");
    }

    public static function onUpdate(string $model): self
    {
        return new self("The tenant columns of [{$model}] cannot be changed.");
    }
}
