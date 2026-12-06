<?php

namespace App\Http\Middleware;

use App\Domain\Tenancy\Permission;
use App\Domain\Tenancy\TenantContext;
use App\Support\Http\ApiException;
use App\Support\Http\ErrorCode;
use Closure;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class RequirePermission
{
    public function __construct(private TenantContext $context) {}

    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        // Without a resolved workspace we cannot tell members from strangers, so say nothing.
        if ($this->context->workspace() === null) {
            throw $request->is('api/*') ? new ApiException(ErrorCode::NotFound, 404) : new NotFoundHttpException;
        }

        foreach ($permissions as $name) {
            $permission = Permission::tryFrom($name)
                ?? throw new InvalidArgumentException("Unknown permission [{$name}].");

            if (! $this->context->can($permission)) {
                throw $request->is('api/*') ? new ApiException(ErrorCode::Forbidden, 403) : new AccessDeniedHttpException;
            }
        }

        return $next($request);
    }
}
