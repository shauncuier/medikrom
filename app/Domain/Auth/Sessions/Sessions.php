<?php

namespace App\Domain\Auth\Sessions;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Models\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * A user's signed-in devices, read from the database session driver's table. Revoking a session
 * also rotates the remember-me token, so a "remember me" cookie on that device cannot sign it back in.
 */
final class Sessions
{
    /** SessionGuard's default remember-me lifetime (about five years), unless the guard sets `remember`. */
    private const REMEMBER_MINUTES = 576000;

    /**
     * A stable, non-reversible handle for a session: the real id is the session's secret.
     */
    public static function publicId(string $sessionId): string
    {
        return substr(hash_hmac('sha256', 'session:'.$sessionId, (string) config('app.key')), 0, 32);
    }

    /**
     * @return list<array{id: string, browser: string|null, platform: string|null, mobile: bool, last_active_at: string, current: bool}>
     */
    public function list(User $user, string $currentId): array
    {
        return array_values(UserSession::query()
            ->where('user_id', $user->getKey())
            ->orderByDesc('last_activity')
            ->get()
            ->sortByDesc(fn (UserSession $session) => $session->id === $currentId)
            ->map(fn (UserSession $session) => [
                'id' => self::publicId($session->id),
                ...UserAgent::describe($session->user_agent),
                'last_active_at' => Carbon::createFromTimestamp($session->last_activity, config('app.timezone'))->toIso8601String(),
                'current' => $session->id === $currentId,
            ])
            ->all());
    }

    /** Revokes one of the user's other sessions; false when no such session exists. */
    public function revoke(User $user, string $publicId, string $currentId): bool
    {
        $session = UserSession::query()
            ->where('user_id', $user->getKey())
            ->where('id', '!=', $currentId)
            ->get(['id'])
            ->first(fn (UserSession $session) => hash_equals(self::publicId($session->id), $publicId));

        if ($session === null) {
            return false;
        }

        UserSession::query()->whereKey($session->id)->delete();
        $this->rotateRememberToken($user);

        Audit::record(AuditAction::AuthSessionRevoked, $user, ['scope' => 'one', 'count' => 1]);

        return true;
    }

    /** Revokes every session but the current one; returns how many were removed. Not audited: callers audit their own action. */
    public function revokeOthers(User $user, string $currentId): int
    {
        $count = UserSession::query()
            ->where('user_id', $user->getKey())
            ->where('id', '!=', $currentId)
            ->delete();

        $this->rotateRememberToken($user);

        return $count;
    }

    /** Revokes every session, e.g. after a password reset by someone who is not signed in. */
    public function revokeAll(User $user): int
    {
        $count = UserSession::query()->where('user_id', $user->getKey())->delete();

        $this->rotateRememberToken($user);

        return $count;
    }

    /**
     * After the remember-me token was rotated, gives this device a cookie with the new token, so
     * the person who revoked the other devices stays remembered here. Only when this request came
     * with a remember-me cookie.
     */
    public function keepThisDeviceRemembered(Request $request, User $user): void
    {
        $guard = Auth::guard('web');

        if (! $guard instanceof SessionGuard || ! $request->cookies->has($guard->getRecallerName())) {
            return;
        }

        $cookies = $guard->getCookieJar();
        $cookies->queue($cookies->make(
            $guard->getRecallerName(),
            $user->getAuthIdentifier().'|'.$user->getRememberToken().'|'.$guard->hashPasswordForCookie($user->getAuthPassword()),
            config()->integer('auth.guards.web.remember', self::REMEMBER_MINUTES),
        ));
    }

    private function rotateRememberToken(User $user): void
    {
        $user->setRememberToken(Str::random(60));
        $user->save();
    }
}
