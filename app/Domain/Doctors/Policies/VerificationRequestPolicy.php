<?php

namespace App\Domain\Doctors\Policies;

use App\Domain\Auth\PlatformRole;
use App\Domain\Doctors\Models\VerificationRequest;
use App\Domain\Tenancy\TenantContext;
use App\Models\User;

/** Only the doctor and super admins (inside Tenancy::system(), which is audited) see a request. */
final class VerificationRequestPolicy
{
    public function view(User $user, VerificationRequest $request): bool
    {
        if ($request->doctorProfile?->user_id === $user->id) {
            return true;
        }

        return self::isReviewer($user);
    }

    /** Doctors never review their own request. */
    public function review(User $user, VerificationRequest $request): bool
    {
        return self::isReviewer($user) && $request->doctorProfile?->user_id !== $user->id;
    }

    private static function isReviewer(User $user): bool
    {
        return app(TenantContext::class)->inSystemMode() && $user->hasPlatformRole(PlatformRole::SuperAdmin);
    }
}
