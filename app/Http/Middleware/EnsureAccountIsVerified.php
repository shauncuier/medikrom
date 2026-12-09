<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Replaces Laravel's `verified` middleware: a phone account proves its number by SMS code,
 * an email account proves its mailbox by link.
 */
class EnsureAccountIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->isVerified()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, __('auth.unverified'));
        }

        return redirect()->guest(route($user->phone !== null ? 'phone.verify.show' : 'verification.notice'));
    }
}
