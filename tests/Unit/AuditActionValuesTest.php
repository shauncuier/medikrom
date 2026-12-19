<?php

use App\Domain\Audit\AuditAction;

test('audit action values are pinned: stored rows reference them', function () {
    expect(array_map(fn (AuditAction $action) => [$action->name, $action->value], AuditAction::cases()))->toBe([
        ['TenancySystem', 'tenancy.system'],
        ['WorkspaceSwitch', 'workspace.switch'],
        ['SecurityCrossTenantDenied', 'security.cross_tenant_denied'],
        ['NotificationOtpSent', 'notification.otp_sent'],
        ['NotificationInvitationSent', 'notification.invitation_sent'],
        ['FileStored', 'file.stored'],
        ['FileViewed', 'file.viewed'],
        ['SecurityMalwareBlocked', 'security.malware_blocked'],
        ['AuthLogin', 'auth.login'],
        ['AuthLogout', 'auth.logout'],
        ['SecurityLoginLocked', 'security.login_locked'],
        ['AuthPasswordReset', 'auth.password_reset'],
        ['AuthPasswordChanged', 'auth.password_changed'],
        ['AuthSessionRevoked', 'auth.session_revoked'],
        ['AuthPhoneVerified', 'auth.phone_verified'],
        ['SecurityUnprovenCredentialsCleared', 'security.unproven_credentials_cleared'],
        ['UserUnverifiedPhonePurged', 'user.unverified_phone_purged'],
        ['WorkspacePracticeCreated', 'workspace.practice_created'],
        ['SecurityBmdcDuplicate', 'security.bmdc_duplicate'],
        ['WorkspaceInvitationCreated', 'workspace.invitation_created'],
        ['WorkspaceInvitationResent', 'workspace.invitation_resent'],
        ['WorkspaceInvitationRevoked', 'workspace.invitation_revoked'],
        ['WorkspaceMemberJoined', 'workspace.member_joined'],
        ['WorkspaceMemberRemoved', 'workspace.member_removed'],
        ['WorkspaceRoleChanged', 'workspace.role_changed'],
        ['SecurityInvitationMismatch', 'security.invitation_mismatch'],
        ['WorkspacePracticeRenamed', 'workspace.practice_renamed'],
        ['DoctorBmdcChanged', 'doctor.bmdc_changed'],
        ['DoctorVerificationReset', 'doctor.verification_reset'],
        ['DoctorVerificationSubmitted', 'doctor.verification_submitted'],
        ['DoctorVerificationWithdrawn', 'doctor.verification_withdrawn'],
        ['DoctorVerificationApproved', 'doctor.verification_approved'],
        ['DoctorVerificationRejected', 'doctor.verification_rejected'],
    ]);
});
