<?php

namespace App\Http\Middleware;

use App\Domain\Tenancy\Permission;
use App\Domain\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class RequirePermission
{
    public function __construct(private TenantContext $context) {}

    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        // Without a resolved workspace we cannot tell members from strangers, so say nothing.
        abort_if($this->context->workspace() === null, 404);

        foreach ($permissions as $name) {
            $permission = Permission::tryFrom($name)
                ?? throw new InvalidArgumentException("Unknown permission [{$name}].");

            abort_unless($this->context->can($permission), 403);
        }

        return $next($request);
    }
}
