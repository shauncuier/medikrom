<?php

namespace App\Domain\Audit;

/**
 * Never rename or remove a case: immutable rows reference these values.
 */
enum AuditAction: string
{
    case TenancySystem = 'tenancy.system';
    case WorkspaceSwitch = 'workspace.switch';
    case SecurityCrossTenantDenied = 'security.cross_tenant_denied';
    case NotificationOtpSent = 'notification.otp_sent';
    case NotificationInvitationSent = 'notification.invitation_sent';
    case FileStored = 'file.stored';
    case FileViewed = 'file.viewed';
    case SecurityMalwareBlocked = 'security.malware_blocked';
}
