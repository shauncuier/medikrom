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
        $chosen = $user instanceof User ? self::supported($user->locale) : null;

        return $chosen ?? self::fromCookie($request) ?? self::DEFAULT;
    }

    /** The guest's language from the df_locale cookie, only if it is exactly a supported locale. */
    public static function fromCookie(Request $request): ?string
    {
        return self::supported($request->cookie(self::COOKIE));
    }

    private static function supported(mixed $value): ?string
    {
        return is_string($value) && in_array($value, self::SUPPORTED, true) ? $value : null;
    }

    private function fromAcceptLanguage(Request $request): string
    {
        $primary = strtolower(strtok(trim(explode(',', (string) $request->header('Accept-Language'))[0]), '-;') ?: '');

        return in_array($primary, self::SUPPORTED, true) ? $primary : self::DEFAULT;
    }
}
