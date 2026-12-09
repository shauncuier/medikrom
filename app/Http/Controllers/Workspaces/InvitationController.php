<?php

namespace App\Http\Controllers\Workspaces;

use App\Domain\Doctors\PracticeRole;
use App\Domain\Workspaces\ActionRefused;
use App\Domain\Workspaces\Invitations\Invitation;
use App\Domain\Workspaces\Invitations\InvitationState;
use App\Domain\Workspaces\Invitations\InviteMember;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workspaces\InviteMemberRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Settings → Staff: send, resend and revoke invitations (member:manage). Invitations are bound
 * through the tenant scope, so another workspace's invitation is a 404.
 */
class InvitationController extends Controller
{
    use ResolvesCurrentPractice;

    public function __construct(private InviteMember $invites) {}

    public function store(InviteMemberRequest $request): RedirectResponse
    {
        $practice = $this->currentPractice();

        try {
            $this->invites->invite($practice, $this->signedInUser($request), $request->recipient(), PracticeRole::from($request->string('role')->value()));
        } catch (ActionRefused $refused) {
            throw ValidationException::withMessages(['contact' => $refused->translated()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.staff.status.invitation-sent')]);

        return back()->with('status', 'invitation-sent');
    }

    public function resend(InviteMemberRequest $request, Invitation $invitation): RedirectResponse
    {
        $practice = $this->currentPractice();
        $this->assertOpen($invitation);

        try {
            $this->invites->resend($practice, $this->signedInUser($request), $invitation, $request->recipient());
        } catch (ActionRefused $refused) {
            throw ValidationException::withMessages(['contact' => $refused->translated()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.staff.status.invitation-sent')]);

        return back()->with('status', 'invitation-sent');
    }

    public function destroy(Invitation $invitation): RedirectResponse
    {
        $this->currentPractice();
        $this->assertOpen($invitation);

        $this->invites->revoke($invitation);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.staff.status.invitation-revoked')]);

        return back()->with('status', 'invitation-revoked');
    }

    /** Accepted and revoked invitations are history; only open ones (pending or expired) can change. */
    private function assertOpen(Invitation $invitation): void
    {
        abort_if(in_array($invitation->state(), [InvitationState::Accepted, InvitationState::Revoked], true), 404);
    }
}
