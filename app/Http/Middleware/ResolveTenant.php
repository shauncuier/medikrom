<?php

namespace App\Http\Middleware;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Tenancy\TenantContext;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceMembership;
use App\Models\User;
use App\Support\Http\ApiException;
use App\Support\Http\ErrorCode;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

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

    /** The long-lived cookie that remembers which workspace a browser last chose. */
    public static function cookieFor(Workspace $workspace): SymfonyCookie
    {
        return Cookie::make(self::COOKIE, (string) $workspace, minutes: 60 * 24 * 365, httpOnly: true, sameSite: 'lax');
    }

    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        $this->context->clear();

        $user = $request->user();
        if (! $user instanceof User) {
            $this->notFound($request);
        }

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

        if ($request->is('api/*') || $request->expectsJson()) {
            $this->notFound($request);
        }

        return $memberships->isEmpty()
            ? redirect()->route('dashboard')
            : redirect()->guest(route('workspaces.index'));
    }

    private function notFound(Request $request): never
    {
        throw $request->is('api/*') ? new ApiException(ErrorCode::NotFound, 404) : new NotFoundHttpException;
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
            $source = 'header';
        } elseif ($queryAllowed && $request->query->has('tenant')) {
            $value = $request->query->all()['tenant'];
            $source = 'query';
        } else {
            return null;
        }

        $membership = self::find($memberships, $value);

        if ($membership === null) {
            $this->auditRefusal($value, $source);
            $this->notFound($request);
        }

        return $membership;
    }

    /** A well-formed workspace the user is not in is worth a row; malformed values are just noise. */
    private function auditRefusal(mixed $value, string $source): void
    {
        $requested = is_string($value) ? Workspace::parse($value) : null;

        if ($requested !== null) {
            Audit::record(AuditAction::SecurityCrossTenantDenied, null, ['requested' => (string) $requested, 'source' => $source]);
        }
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
