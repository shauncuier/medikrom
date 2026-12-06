<?php

namespace App\Domain\Tenancy;

use App\Domain\Doctors\PracticeRole;
use App\Domain\Organizations\OrganizationRole;

final readonly class WorkspaceMembership
{
    public function __construct(
        public Workspace $workspace,
        public string $name,
        public OrganizationRole|PracticeRole $role,
    ) {}

    /** @return array{id: string, type: string, name: string, role: string} */
    public function toArray(): array
    {
        return [
            'id' => (string) $this->workspace,
            'type' => $this->workspace->type->value,
            'name' => $this->name,
            'role' => $this->role->value,
        ];
    }
}
