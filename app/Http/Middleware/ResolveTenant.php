<?php

namespace App\Http\Middleware;

use App\Domain\Tenancy\TenantContext;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceMembership;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chooses the workspace for this request from the X-Tenant header, the ?tenant= query
 * (only on routes flagged with the `tenant_query` default) or the df_tenant cookie, and
 * only ever from the signed-in user's own memberships.
 */
class ResolveTenant
{
    public const COOKIE = 'df_tenant';

    public const HEADER = 'X-Tenant';

    public function __construct(private TenantContext $context) {}

    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        $this->context->clear();

        $user = $request->user();
        abort_unless($user instanceof User, 404);

        $optional = $mode === 'optional';
        $memberships = $user->workspaces();
        $request->attributes->set('workspaces', $memberships);

        $membership = $this->explicitChoice($request, $memberships)
            ?? $this->cookieChoice($request, $memberships)
            ?? ($memberships->count() === 1 ? $memberships->first() : null);

        if ($membership !== null) {
            $this->context->set($membership->workspace, $membership->role);

            return $next($request);
        }

        if ($optional) {
            return $next($request);
        }

        abort_if($request->is('api/*') || $request->expectsJson(), 404);

        return $memberships->isEmpty()
            ? redirect()->route('dashboard')
            : redirect()->guest(route('workspaces.index'));
    }

    /** @param Collection<int, WorkspaceMembership> $memberships */
    private function explicitChoice(Request $request, Collection $memberships): ?WorkspaceMembership
    {
        $route = $request->route();
        $queryAllowed = $route !== null && ($route->defaults['tenant_query'] ?? false) === true;
        // Route defaults are also passed to the action as parameters; this flag is ours only.
        $route?->forgetParameter('tenant_query');

        if ($request->headers->has(self::HEADER)) {
            $value = $request->headers->get(self::HEADER);
        } elseif ($queryAllowed && $request->query->has('tenant')) {
            $value = $request->query->all()['tenant'];
        } else {
            return null;
        }

        return self::find($memberships, $value) ?? abort(404);
    }

    /** @param Collection<int, WorkspaceMembership> $memberships */
    private function cookieChoice(Request $request, Collection $memberships): ?WorkspaceMembership
    {
        if (! $request->cookies->has(self::COOKIE)) {
            return null;
        }

        $membership = self::find($memberships, $request->cookie(self::COOKIE));

        if ($membership === null) {
            Cookie::queue(Cookie::forget(self::COOKIE));
        }

        return $membership;
    }

    /** @param Collection<int, WorkspaceMembership> $memberships */
    public static function find(Collection $memberships, mixed $value): ?WorkspaceMembership
    {
        $workspace = is_string($value) ? Workspace::parse($value) : null;

        if ($workspace === null) {
            return null;
        }

        return $memberships->first(
            fn (WorkspaceMembership $membership) => $membership->workspace->type === $workspace->type
                && $membership->workspace->id === $workspace->id,
        );
    }
}
