<?php

namespace App\Http\Controllers\Workspaces;

use App\Domain\Workspaces\ActionRefused;
use App\Domain\Workspaces\Invitations\AcceptInvitation;
use App\Domain\Workspaces\Invitations\InvitationState;
use App\Http\Controllers\Controller;
use App\Http\Middleware\ResolveTenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * F3: /invitations/{token}. Signed-out visitors see the practice and the number hint and are sent
 * back here after signing in or up (url.intended); unverified accounts prove their number first.
 * Joining is an explicit POST, never a side effect of opening the link.
 */
class AcceptInvitationController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $user->isVerified()) {
            return redirect()->guest(route($user->phone !== null ? 'phone.verify.show' : 'verification.notice'));
        }

        $invitation = AcceptInvitation::find($token);
        $state = $invitation?->state() ?? InvitationState::Invalid;
        // Only a live invitation names the practice and the number hint; a used, cancelled or
        // expired link (which may have been forwarded or leaked) reveals nothing but its state.
        $pending = $state === InvitationState::Pending ? $invitation : null;

        if (! $user instanceof User && $pending !== null) {
            $request->session()->put('url.intended', route('invitations.show', $token));
        }

        $response = Inertia::render('invitations/accept', [
            'token' => $pending === null ? null : $token,
            'state' => $state->value,
            'invitation' => $pending === null ? null : [
                'workspace' => $pending->practice?->workspaceName() ?? (string) $pending->organization?->name,
                'recipient' => $pending->displayRecipient(),
                'channel' => $pending->channel->value,
                'role' => $pending->role,
            ],
            'signedIn' => $user instanceof User,
            'matches' => $user instanceof User && $pending !== null && $pending->isFor($user),
        ])->toResponse($request);

        // The token is in the path: never leak it to another site through the Referer header.
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }

    public function store(Request $request, string $token, AcceptInvitation $accept): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        try {
            $invitation = $accept($token, $user);
        } catch (ActionRefused $refused) {
            throw ValidationException::withMessages(['invitation' => $refused->translated()]);
        }

        Cookie::queue(ResolveTenant::cookieFor($invitation->workspace()));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('app.dashboard.invitation_accepted')]);

        return redirect()->route('dashboard')->with('status', 'invitation-accepted');
    }
}
