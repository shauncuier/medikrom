<?php

namespace App\Domain\Tenancy;

use RuntimeException;

final class MissingTenantContext extends RuntimeException
{
    public static function for(?string $model = null): self
    {
        return new self($model === null
            ? 'No tenant workspace is set for this request.'
            : "No tenant workspace is set; refusing to touch [{$model}].");
    }

    public static function unownedRow(string $model): self
    {
        return new self("Creating [{$model}] in system mode requires organization_id or practice_doctor_id to be set.");
    }
}
