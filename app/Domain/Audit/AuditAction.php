<?php

namespace App\Domain\Audit;

enum AuditAction: string
{
    case TenancySystem = 'tenancy.system';
    case WorkspaceSwitch = 'workspace.switch';
    case SecurityCrossTenantDenied = 'security.cross_tenant_denied';
}
