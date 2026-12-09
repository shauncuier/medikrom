<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs on every web request. Until a phone account has proven its number by SMS code, whoever holds
 * it may not attach a second factor to it (two-factor or a passkey); otherwise a squatter could keep
 * the account after the real owner recovers the number. Fortify registers these routes itself, so
 * they are matched by name here.
 */
class RequireProvenPhone
{
    /** @var list<string> */
    public const GUARDED_ROUTES = [
        'two-factor.enable',
        'two-factor.confirm',
        'two-factor.regenerate-recovery-codes',
        'passkey.registration-options',
        'passkey.store',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->hasUnprovenPhone() || ! $request->routeIs(...self::GUARDED_ROUTES)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, __('auth.unverified'));
        }

        return redirect()->route('phone.verify.show');
    }
}
