<?php

use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\EnsureAccountIsVerified;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequirePermission;
use App\Http\Middleware\RequireProvenPhone;
use App\Http\Middleware\RequireStaffMfa;
use App\Http\Middleware\RequireSuperAdmin;
use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ThrottleRegistration;
use App\Http\Middleware\WarnUntrustedForwarding;
use App\Support\Http\ApiException;
use App\Support\Http\ErrorCode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AssignRequestId::class);
        $middleware->append(WarnUntrustedForwarding::class);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            SetLocale::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            RequireStaffMfa::class,
            RequireProvenPhone::class,
            ThrottleRegistration::class,
        ]);

        $middleware->api(append: [SetLocale::class]);

        $middleware->alias([
            'tenant' => ResolveTenant::class,
            'perm' => RequirePermission::class,
            'super-admin' => RequireSuperAdmin::class,
            // Phone accounts verify by SMS code, email accounts by link.
            'verified' => EnsureAccountIsVerified::class,
        ]);

        // Route-model binding of tenant-owned models needs the tenant already resolved.
        $middleware->prependToPriorityList(SubstituteBindings::class, ResolveTenant::class);
        $middleware->appendToPriorityList(ResolveTenant::class, RequirePermission::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $envelope = fn (ErrorCode $code, int $status, ?string $message = null, array $details = [], array $headers = []) => response()->json(
                ['error' => array_filter([
                    'code' => $code->value,
                    'message' => $message ?? $code->defaultMessage(),
                    'details' => $details,
                ], fn ($value) => $value !== [])],
                $status,
                $headers,
            );

            return match (true) {
                $e instanceof ApiException => $envelope($e->errorCode, $e->status, $e->getMessage(), $e->details),
                $e instanceof ValidationException => $envelope(ErrorCode::ValidationFailed, 422, $e->getMessage(), $e->errors()),
                $e instanceof AuthenticationException => $envelope(ErrorCode::Unauthenticated, 401),
                $e instanceof AuthorizationException => $envelope(ErrorCode::Forbidden, 403),
                $e instanceof ModelNotFoundException => $envelope(ErrorCode::NotFound, 404),
                $e instanceof HttpExceptionInterface => $envelope(
                    $code = ErrorCode::forStatus($e->getStatusCode()),
                    $e->getStatusCode(),
                    $code === ErrorCode::HttpError && $e->getMessage() !== '' ? $e->getMessage() : null,
                    headers: $e->getHeaders(),
                ),
                default => $envelope(
                    ErrorCode::ServerError,
                    500,
                    config('app.debug') ? $e->getMessage() : null,
                ),
            };
        });
    })->create();
