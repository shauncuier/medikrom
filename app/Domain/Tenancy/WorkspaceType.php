<?php

namespace App\Domain\Tenancy;

enum WorkspaceType: string
{
    case Organization = 'org';
    case Practice = 'practice';

    public function column(): string
    {
        return match ($this) {
            self::Organization => 'organization_id',
            self::Practice => 'practice_doctor_id',
        };
    }
}
