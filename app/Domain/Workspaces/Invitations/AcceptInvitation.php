<?php

namespace App\Domain\Workspaces\Invitations;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Tenancy\Tenancy;
use App\Domain\Tenancy\WorkspaceType;
use App\Domain\Workspaces\ActionRefused;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * F3: the holder of an invitation link joins the workspace. The signed-in account must have
 * proven the invited phone or email; the invitation is consumed with a conditional update, so two
 * concurrent accepts cannot both succeed.
 */
final class AcceptInvitation
{
    /** The invitation a link points at, whatever its state; null for unknown or malformed tokens. */
    public static function find(string $token): ?Invitation
    {
        if (! Invitation::isWellFormedToken($token)) {
            return null;
        }

        // The visitor is not a member yet, so there is no tenant context to look it up in.
        return Tenancy::system(fn () => Invitation::query()
            ->with(['practice', 'organization'])
            ->where('token_hash', Invitation::hashToken($token))
            ->first());
    }

    /** @throws ActionRefused */
    public function __invoke(string $token, User $user): Invitation
    {
        $invitation = self::find($token) ?? throw new ActionRefused('app.invitations.errors.invalid');

        match ($invitation->state()) {
            InvitationState::Accepted => throw new ActionRefused('app.invitations.errors.accepted'),
            InvitationState::Revoked => throw new ActionRefused('app.invitations.errors.revoked'),
            InvitationState::Expired => throw new ActionRefused('app.invitations.errors.expired'),
            default => null,
        };

        // V1 only invites into practices (SPEC-workspaces assumption 1).
        if ($invitation->workspace()->type !== WorkspaceType::Practice) {
            throw new ActionRefused('app.invitations.errors.invalid');
        }

        if (! $user->isVerified() || ! $invitation->isFor($user)) {
            Audit::record(AuditAction::SecurityInvitationMismatch, null, ['invitation_id' => $invitation->id], $user, $invitation->workspace());

            throw new ActionRefused(
                $invitation->channel === InvitationChannel::Phone ? 'app.invitations.errors.mismatch_phone' : 'app.invitations.errors.mismatch_email',
                ['hint' => $invitation->recipient_hint],
            );
        }

        return DB::transaction(function () use ($invitation, $user) {
            $consumed = Tenancy::system(fn () => Invitation::query()
                ->whereKey($invitation->id)
                ->pending()
                ->update(['accepted_at' => now(), 'accepted_by' => $user->id]));

            if ($consumed !== 1) {
                throw new ActionRefused('app.invitations.errors.accepted');
            }

            $member = PracticeMember::query()->firstOrCreate(
                ['practice_doctor_id' => $invitation->practice_doctor_id, 'user_id' => $user->id],
                ['role' => $invitation->practiceRole()],
            );

            Audit::record(
                AuditAction::WorkspaceMemberJoined,
                $member,
                ['invitation_id' => $invitation->id, 'role' => $member->role->value, 'already_member' => ! $member->wasRecentlyCreated],
                $user,
                $invitation->workspace(),
            );

            return $invitation;
        });
    }
}
