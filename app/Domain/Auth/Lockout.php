<?php

namespace App\Domain\Auth;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;

/**
 * Fortify's authenticateUsing callback: signs in by phone or email and locks an account for
 * 15 minutes after 5 wrong passwords, counting only failures less than 15 minutes apart. Unknown
 * accounts count and lock the same way (in the cache) and cost the same hashing, so neither a
 * lockout message nor its timing reveals that an account exists.
 */
final class Lockout
{
    public const MAX_FAILURES = 5;

    public const MINUTES = 15;

    /**
     * A hash of a random string nobody knows, made once with the configured hasher and cost (cached
     * under a key that changes with the hashing config). Checked for unknown identifiers so they
     * cost the same hashing work as a wrong password on a real account.
     */
    public static function dummyHash(): string
    {
        $hash = Cache::rememberForever(
            'auth:dummy-hash:'.hash('sha256', serialize(config('hashing'))),
            fn () => Hash::make(Str::random(40)),
        );

        return is_string($hash) ? $hash : Hash::make(Str::random(40));
    }

    public function __invoke(Request $request): ?User
    {
        $identifier = LoginIdentifier::parse($request->input(Fortify::username()));
        $password = (string) $request->input('password');

        $user = $identifier === null ? null : User::query()->where($identifier->column, $identifier->value)->first();

        if ($user === null) {
            Hash::check($password, self::dummyHash());
            $this->failUnknown($identifier === null ? (string) $request->input(Fortify::username()) : $identifier->value);

            return null;
        }

        if ($user->isLocked()) {
            // Same hashing work as a locked unknown identifier, so the lock does not reveal the account.
            Hash::check($password, self::dummyHash());

            throw $this->locked((int) ceil(now()->diffInSeconds($user->locked_until, true) / 60));
        }

        if (! Hash::check($password, $user->password)) {
            $this->failKnown($user);

            return null;
        }

        if ($user->failed_logins !== 0 || $user->locked_until !== null || $user->last_failed_at !== null) {
            $user->forceFill(['failed_logins' => 0, 'last_failed_at' => null, 'locked_until' => null])->save();
        }

        // Same as Fortify's default path: upgrade the hash when the cost or algorithm changed.
        if (config('hashing.rehash_on_login', true) && Hash::needsRehash($user->password)) {
            $user->forceFill(['password' => $password])->save();
        }

        return $user;
    }

    /**
     * Counts a wrong password with a compare-and-swap on (failed_logins, last_failed_at), so parallel
     * failures are neither lost nor double-counted and exactly one of them applies the lock.
     * Failures stop counting once the last one is MINUTES old; a count with no time never counts.
     */
    private function failKnown(User $user): void
    {
        Log::info('auth.login_failed', ['user_id' => $user->getKey()]);

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $row = User::query()->whereKey($user->getKey())->first(['id', 'failed_logins', 'last_failed_at']);

            if ($row === null) {
                return;
            }

            $lastFailedAt = $row->getRawOriginal('last_failed_at');
            $recent = $row->last_failed_at !== null && $row->last_failed_at->isAfter(now()->subMinutes(self::MINUTES));
            $failures = ($recent ? $row->failed_logins : 0) + 1;
            $locks = $failures >= self::MAX_FAILURES;

            $swapped = User::query()
                ->whereKey($user->getKey())
                ->where('failed_logins', $row->failed_logins)
                ->where(fn (Builder $query) => $lastFailedAt === null
                    ? $query->whereNull('last_failed_at')
                    : $query->where('last_failed_at', $lastFailedAt))
                ->update($locks
                    ? ['failed_logins' => 0, 'last_failed_at' => null, 'locked_until' => now()->addMinutes(self::MINUTES)]
                    : ['failed_logins' => $failures, 'last_failed_at' => now()]);

            if ($swapped === 0) {
                continue;
            }

            if ($locks) {
                Audit::record(AuditAction::SecurityLoginLocked, $user, ['failures' => self::MAX_FAILURES, 'minutes' => self::MINUTES]);

                throw $this->locked(self::MINUTES);
            }

            return;
        }
    }

    private function failUnknown(string $identifier): void
    {
        $key = 'auth:unknown:'.hash_hmac('sha256', $identifier, (string) config('app.key'));
        $lockedUntil = Cache::get($key.':locked');

        if (is_int($lockedUntil) && $lockedUntil > now()->getTimestamp()) {
            throw $this->locked((int) ceil(($lockedUntil - now()->getTimestamp()) / 60));
        }

        // Same window as a real account: the count restarts once the last failure is MINUTES old.
        if (! Cache::has($key.':last')) {
            Cache::put($key.':failures', 0, now()->addDay());
        }
        $failures = (int) Cache::increment($key.':failures');
        Cache::put($key.':last', now()->getTimestamp(), now()->addMinutes(self::MINUTES));

        if ($failures >= self::MAX_FAILURES) {
            Cache::forget($key.':failures');
            Cache::forget($key.':last');
            Cache::put($key.':locked', now()->addMinutes(self::MINUTES)->getTimestamp(), now()->addMinutes(self::MINUTES));

            throw $this->locked(self::MINUTES);
        }
    }

    private function locked(int $minutes): ValidationException
    {
        return ValidationException::withMessages([
            Fortify::username() => [__('auth.locked', ['minutes' => max(1, $minutes)])],
        ]);
    }
}
