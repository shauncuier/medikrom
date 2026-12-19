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
    case AuthLogin = 'auth.login';
    case AuthLogout = 'auth.logout';
    case SecurityLoginLocked = 'security.login_locked';
    case AuthPasswordReset = 'auth.password_reset';
    case AuthPasswordChanged = 'auth.password_changed';
    case AuthSessionRevoked = 'auth.session_revoked';
    case AuthPhoneVerified = 'auth.phone_verified';
    case SecurityUnprovenCredentialsCleared = 'security.unproven_credentials_cleared';
    case UserUnverifiedPhonePurged = 'user.unverified_phone_purged';
    case WorkspacePracticeCreated = 'workspace.practice_created';
    case SecurityBmdcDuplicate = 'security.bmdc_duplicate';
    case WorkspaceInvitationCreated = 'workspace.invitation_created';
    case WorkspaceInvitationResent = 'workspace.invitation_resent';
    case WorkspaceInvitationRevoked = 'workspace.invitation_revoked';
    case WorkspaceMemberJoined = 'workspace.member_joined';
    case WorkspaceMemberRemoved = 'workspace.member_removed';
    case WorkspaceRoleChanged = 'workspace.role_changed';
    case SecurityInvitationMismatch = 'security.invitation_mismatch';
    case WorkspacePracticeRenamed = 'workspace.practice_renamed';
    case DoctorBmdcChanged = 'doctor.bmdc_changed';
    case DoctorVerificationReset = 'doctor.verification_reset';
    case DoctorVerificationSubmitted = 'doctor.verification_submitted';
    case DoctorVerificationWithdrawn = 'doctor.verification_withdrawn';
    case DoctorVerificationApproved = 'doctor.verification_approved';
    case DoctorVerificationRejected = 'doctor.verification_rejected';
    case ChamberCreated = 'chamber.created';
    case ChamberUpdated = 'chamber.updated';
    case ChamberArchived = 'chamber.archived';
    case ChamberRestored = 'chamber.restored';
    case ChamberHolidayAdded = 'chamber.holiday_added';
    case ChamberHolidayRemoved = 'chamber.holiday_removed';
    case ScheduleCreated = 'schedule.created';
    case ScheduleUpdated = 'schedule.updated';
    case ScheduleDeleted = 'schedule.deleted';
    case DoctorLeaveAdded = 'doctor.leave_added';
    case DoctorLeaveRemoved = 'doctor.leave_removed';
}
