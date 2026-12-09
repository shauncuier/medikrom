<?php

namespace App\Domain\Auth;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * The "require MFA for staff" platform setting (config now, admin UI later).
 */
final class StaffMfa
{
    /** An explicit setting wins; unset means on in production only. */
    public static function required(): bool
    {
        $setting = config('security.require_mfa_for_staff');

        if ($setting === null || $setting === '') {
            return app()->isProduction();
        }

        return filter_var($setting, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * User::isStaff() (up to three queries) worked out once per request and user, so the global
     * middleware and the security page share the answer.
     */
    public static function isStaff(Request $request, User $user): bool
    {
        $key = 'staff_mfa.is_staff.'.$user->getKey();

        if (! $request->attributes->has($key)) {
            $request->attributes->set($key, $user->isStaff());
        }

        return $request->attributes->get($key) === true;
    }
}
