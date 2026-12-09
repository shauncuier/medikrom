<?php

namespace App\Domain\Workspaces\Invitations;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Auth\StaffMfa;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Notifications\Notifications\InvitationSent;
use App\Domain\Workspaces\ActionRefused;
use App\Domain\Workspaces\SafeName;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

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
        $this->assertInviterMayInvite($inviter);

        if ($this->isMember($practice, $recipient)) {
            throw new ActionRefused('app.staff.errors.already_member');
        }

        $open = Invitation::query()->open()->where('recipient_hash', $recipient->hash())->first();

        if ($open === null && Invitation::query()->pending()->count() >= self::MAX_PENDING) {
            throw new ActionRefused('app.staff.errors.too_many_pending', ['max' => self::MAX_PENDING]);
        }

        $this->claimSend($practice, $recipient);
        $token = Invitation::newToken();

        try {
            $invitation = $this->persist($open, $recipient, $role, $inviter, $token);
        } catch (UniqueConstraintViolationException) {
            // A concurrent invite for the same recipient created the open row first: rotate that one
            // (or, if it is already gone again, create it once more). A second clash is refused.
            try {
                $invitation = $this->persist(
                    Invitation::query()->open()->where('recipient_hash', $recipient->hash())->first(),
                    $recipient, $role, $inviter, $token,
                );
            } catch (UniqueConstraintViolationException) {
                throw new ActionRefused('app.staff.errors.try_again');
            }
        }

        $this->send($practice, $inviter, $recipient, $token);

        return $invitation;
    }

    private function persist(?Invitation $open, Recipient $recipient, PracticeRole $role, User $inviter, string $token): Invitation
    {
        return DB::transaction(function () use ($open, $recipient, $role, $inviter, $token) {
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
    }

    /**
     * A new token for an open invitation; the old link stops working at once. Only a hash of the
     * address is stored, so the inviter types it again and it must match.
     *
     * @throws ActionRefused
     */
    public function resend(DoctorProfile $practice, User $inviter, Invitation $invitation, Recipient $recipient): void
    {
        $this->assertInviterMayInvite($inviter);

        if ($recipient->channel !== $invitation->channel || ! hash_equals($invitation->recipient_hash, $recipient->hash())) {
            throw new ActionRefused('app.staff.errors.resend_mismatch');
        }

        $this->claimSend($practice, $recipient);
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

    /**
     * Invitations text a number on the inviter's behalf, so when staff must use MFA the inviter
     * must have it too (RequireStaffMfa already redirects them; this holds if a route is ever exempt).
     *
     * @throws ActionRefused
     */
    private function assertInviterMayInvite(User $inviter): void
    {
        if (StaffMfa::required() && ! $inviter->hasMultiFactor()) {
            throw new ActionRefused('app.staff.errors.mfa_required');
        }
    }

    /**
     * Claims one unit of every send cap with atomic increments (parallel requests cannot both pass a
     * check before either records), giving back what it took when a cap refuses. The per-recipient
     * cap spans all workspaces, so one number cannot be flooded by many practices.
     *
     * @throws ActionRefused
     */
    private function claimSend(DoctorProfile $practice, Recipient $recipient): void
    {
        /** @var array<string, array{int, int, string}> $caps key => [max, window seconds, refusal] */
        $caps = [
            'workspace-invites:'.$practice->id => [self::MAX_PER_HOUR, 3600, 'app.staff.errors.rate_limited'],
            'workspace-invites-day:'.$practice->id => [config()->integer('security.invites_per_workspace_per_day'), 86400, 'app.staff.errors.workspace_daily_limit'],
            'invites-recipient-day:'.$recipient->hash() => [config()->integer('security.invites_per_recipient_per_day'), 86400, 'app.staff.errors.recipient_daily_limit'],
        ];

        $claimed = [];

        foreach ($caps as $key => [$max, $window, $refusal]) {
            $claimed[$key] = $window;

            if (RateLimiter::increment($key, $window) > $max) {
                foreach ($claimed as $claimedKey => $claimedWindow) {
                    RateLimiter::decrement($claimedKey, $claimedWindow);
                }

                throw new ActionRefused($refusal, ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]);
            }
        }
    }

    /** Emails are compared lower-cased on both sides: accounts may store them as typed. */
    private function isMember(DoctorProfile $practice, Recipient $recipient): bool
    {
        $users = PracticeMember::query()
            ->where('practice_doctor_id', $practice->id)
            ->with('user:id,phone,email')
            ->get()
            ->pluck('user');

        return $users->contains(fn (?User $user) => $user !== null && ($recipient->channel === InvitationChannel::Phone
            ? $user->phone === $recipient->address
            : $user->email !== null && Str::lower($user->email) === $recipient->address));
    }

    private function send(DoctorProfile $practice, User $inviter, Recipient $recipient, string $token): void
    {
        $channel = $recipient->channel === InvitationChannel::Phone ? 'sms' : 'mail';

        Notification::route($channel, $recipient->address)->notify(new InvitationSent(
            $practice->workspaceName(),
            // The account name is free text the inviter chose; if it could carry a link or a number,
            // the email names the practice instead (the SMS never names the inviter).
            SafeName::isSafe($inviter->name) ? $inviter->name : $practice->workspaceName(),
            route('invitations.show', $token),
        ));
    }
}
