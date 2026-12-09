<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * In production, a request with X-Forwarded-For while TRUSTED_PROXIES is empty means the app sits
 * behind a proxy it does not trust: every client then shares the proxy's IP, so the per-IP sign-in,
 * sign-up and OTP limits become site-wide. Logs a critical message at most once an hour (no header
 * values) and lets the request through.
 */
class WarnUntrustedForwarding
{
    public const WARNED_KEY = 'proxies:untrusted-forwarding-warning';

    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isProduction()
            && $request->headers->has('X-Forwarded-For')
            && empty(config('trustedproxy.proxies'))
            && Cache::add(self::WARNED_KEY, true, now()->addHour())) {
            Log::critical('Requests arrive through a proxy but TRUSTED_PROXIES is empty; per-IP limits are site-wide.');
        }

        return $next($request);
    }
}
