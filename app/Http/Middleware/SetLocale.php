<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const SUPPORTED = ['en', 'bn'];

    public const COOKIE = 'df_locale';

    public const DEFAULT = 'en';

    public function handle(Request $request, Closure $next): Response
    {
        App::setLocale($this->resolve($request));

        return $next($request);
    }

    private function resolve(Request $request): string
    {
        if ($request->is('api/*')) {
            return $this->fromAcceptLanguage($request);
        }

        $user = $request->user();
        $candidate = $user instanceof User ? $user->locale : $request->cookie(self::COOKIE);

        return is_string($candidate) && in_array($candidate, self::SUPPORTED, true) ? $candidate : self::DEFAULT;
    }

    private function fromAcceptLanguage(Request $request): string
    {
        $primary = strtolower(strtok(trim(explode(',', (string) $request->header('Accept-Language'))[0]), '-;') ?: '');

        return in_array($primary, self::SUPPORTED, true) ? $primary : self::DEFAULT;
    }
}
