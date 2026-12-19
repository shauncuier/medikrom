<?php

namespace App\Http\Middleware;

use App\Domain\Auth\PlatformRole;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin screens answer 404 to everyone but super admins, so they do not reveal that they exist.
 * MFA is enforced for super admins by RequireStaffMfa (they count as staff).
 */
class RequireSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->hasPlatformRole(PlatformRole::SuperAdmin), 404);

        return $next($request);
    }
}
