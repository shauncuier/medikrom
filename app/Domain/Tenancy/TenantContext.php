<?php

namespace App\Domain\Tenancy;

use App\Domain\Doctors\PracticeRole;
use App\Domain\Organizations\OrganizationRole;

/**
 * Per-request / per-job tenant state; bound as a scoped singleton.
 */
final class TenantContext
{
    private ?Workspace $workspace = null;

    private OrganizationRole|PracticeRole|null $role = null;

    private bool $system = false;

    public function set(Workspace $workspace, OrganizationRole|PracticeRole $role): void
    {
        $this->workspace = $workspace;
        $this->role = $role;
    }

    public function clear(): void
    {
        $this->workspace = null;
        $this->role = null;
    }

    public function workspace(): ?Workspace
    {
        return $this->workspace;
    }

    public function requireWorkspace(?string $model = null): Workspace
    {
        return $this->workspace ?? throw MissingTenantContext::for($model);
    }

    public function role(): OrganizationRole|PracticeRole|null
    {
        return $this->role;
    }

    /** @return list<Permission> */
    public function permissions(): array
    {
        return $this->role === null ? [] : Permissions::for($this->role);
    }

    public function can(Permission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    public function inSystemMode(): bool
    {
        return $this->system;
    }

    /**
     * @internal Use Tenancy::system().
     *
     * @return bool the previous mode, to be restored by the caller
     */
    public function swapSystemMode(bool $on): bool
    {
        [$previous, $this->system] = [$this->system, $on];

        return $previous;
    }
}
