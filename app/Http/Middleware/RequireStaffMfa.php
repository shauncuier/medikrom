<?php

namespace App\Http\Middleware;

use App\Domain\Auth\StaffMfa;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs on every web request. Sends staff without two-factor or a passkey to Settings → Security
 * until they add one; patients-only accounts are exempt. Only the routes needed to set up MFA,
 * verify the account, switch language or sign out stay reachable, so a new route is covered by default.
 */
class RequireStaffMfa
{
    /** @var list<string> route-name patterns that never need MFA */
    public const EXEMPT_ROUTES = [
        'home',
        'locale.update',
        'logout',
        'security.edit',
        'user-password.update',
        'password.*',
        'two-factor.*',
        'passkey.*',
        'well-known.passkeys',
        'verification.*',
        'phone.verify.*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User
            || $request->routeIs(...self::EXEMPT_ROUTES)
            || ! StaffMfa::required()
            || ! StaffMfa::isStaff($request, $user)
            || $user->hasMultiFactor()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, __('auth.mfa_required'));
        }

        return redirect()->route('security.edit')->with('status', 'mfa-required');
    }
}
