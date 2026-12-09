<?php

namespace App\Http\Controllers\Settings;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Auth\Sessions\Sessions;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings → Sessions: the user's signed-in devices, with revoke one / revoke all others.
 */
class SessionsController extends Controller
{
    public function __construct(private Sessions $sessions) {}

    public function index(Request $request): Response
    {
        return Inertia::render('settings/sessions', [
            'sessions' => $this->sessions->list($request->user() ?? abort(401), $request->session()->getId()),
            'tracked' => config('session.driver') === 'database',
        ]);
    }

    public function destroy(Request $request, string $session): RedirectResponse
    {
        $user = $request->user() ?? abort(401);

        if (! $this->sessions->revoke($user, $session, $request->session()->getId())) {
            abort(404);
        }
        $this->sessions->keepThisDeviceRemembered($request, $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('auth.sessions.revoked_one')]);

        return back();
    }

    public function destroyOthers(Request $request): RedirectResponse
    {
        $user = $request->user() ?? abort(401);
        $count = $this->sessions->revokeOthers($user, $request->session()->getId());
        $this->sessions->keepThisDeviceRemembered($request, $user);

        Audit::record(AuditAction::AuthSessionRevoked, $user, ['scope' => 'others', 'count' => $count], $user);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('auth.sessions.revoked_others')]);

        return back();
    }
}
