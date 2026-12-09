<?php

namespace App\Domain\Workspaces\Invitations;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Notifications\Notifications\InvitationSent;
use App\Domain\Workspaces\ActionRefused;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Sends (or re-sends) an invitation to join the current practice. The caller must hold
 * member:manage in that practice. The answer never depends on whether the invited person has
 * an account; only already being in this practice (visible on the staff list anyway) is refused.
 */
final class InviteMember
{
    public const MAX_PENDING = 20;

    public const MAX_PER_HOUR = 10;

    /** @throws ActionRefused */
    public function invite(DoctorProfile $practice, User $inviter, Recipient $recipient, PracticeRole $role): Invitation
    {
        if ($this->isMember($practice, $recipient)) {
            throw new ActionRefused('app.staff.errors.already_member');
        }

        $open = Invitation::query()->open()->where('recipient_hash', $recipient->hash())->first();

        if ($open === null && Invitation::query()->pending()->count() >= self::MAX_PENDING) {
            throw new ActionRefused('app.staff.errors.too_many_pending', ['max' => self::MAX_PENDING]);
        }

        $this->claimSend($practice);
        $token = Invitation::newToken();

        $invitation = DB::transaction(function () use ($open, $recipient, $role, $inviter, $token) {
            $invitation = $open ?? new Invitation([
                'channel' => $recipient->channel,
                'recipient_hash' => $recipient->hash(),
                'recipient_hint' => $recipient->hint(),
            ]);

            $invitation->fill([
                'role' => $role->value,
                'token_hash' => Invitation::hashToken($token),
                'expires_at' => now()->addDays(Invitation::TTL_DAYS),
                'invited_by' => $inviter->id,
            ])->save();

            Audit::record(
                $open === null ? AuditAction::WorkspaceInvitationCreated : AuditAction::WorkspaceInvitationResent,
                $invitation,
                ['channel' => $recipient->channel->value, 'role' => $role->value],
            );

            return $invitation;
        });

        $this->send($practice, $inviter, $recipient, $token);

        return $invitation;
    }

    /**
     * A new token for an open invitation; the old link stops working at once. Only a hash of the
     * address is stored, so the inviter types it again and it must match.
     *
     * @throws ActionRefused
     */
    public function resend(DoctorProfile $practice, User $inviter, Invitation $invitation, Recipient $recipient): void
    {
        if ($recipient->channel !== $invitation->channel || ! hash_equals($invitation->recipient_hash, $recipient->hash())) {
            throw new ActionRefused('app.staff.errors.resend_mismatch');
        }

        $this->claimSend($practice);
        $token = Invitation::newToken();

        DB::transaction(function () use ($invitation, $inviter, $token) {
            $invitation->forceFill([
                'token_hash' => Invitation::hashToken($token),
                'expires_at' => now()->addDays(Invitation::TTL_DAYS),
                'invited_by' => $inviter->id,
            ])->save();

            Audit::record(AuditAction::WorkspaceInvitationResent, $invitation, ['channel' => $invitation->channel->value, 'role' => $invitation->role]);
        });

        $this->send($practice, $inviter, $recipient, $token);
    }

    public function revoke(Invitation $invitation): void
    {
        DB::transaction(function () use ($invitation) {
            $invitation->forceFill(['revoked_at' => now()])->save();

            Audit::record(AuditAction::WorkspaceInvitationRevoked, $invitation, ['channel' => $invitation->channel->value]);
        });
    }

    /** @throws ActionRefused */
    private function claimSend(DoctorProfile $practice): void
    {
        $key = 'workspace-invites:'.$practice->id;

        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_HOUR)) {
            throw new ActionRefused('app.staff.errors.rate_limited', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]);
        }

        RateLimiter::hit($key, 3600);
    }

    private function isMember(DoctorProfile $practice, Recipient $recipient): bool
    {
        $column = $recipient->channel === InvitationChannel::Phone ? 'phone' : 'email';

        return PracticeMember::query()
            ->where('practice_doctor_id', $practice->id)
            ->whereHas('user', fn ($query) => $query->where($column, $recipient->address))
            ->exists();
    }

    private function send(DoctorProfile $practice, User $inviter, Recipient $recipient, string $token): void
    {
        $channel = $recipient->channel === InvitationChannel::Phone ? 'sms' : 'mail';

        Notification::route($channel, $recipient->address)->notify(new InvitationSent(
            $practice->workspaceName(),
            $inviter->name,
            route('invitations.show', $token),
        ));
    }
}
