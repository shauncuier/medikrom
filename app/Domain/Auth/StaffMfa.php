<?php

namespace App\Domain\Auth;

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
}
