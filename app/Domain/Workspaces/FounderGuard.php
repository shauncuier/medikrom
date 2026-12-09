<?php

namespace App\Domain\Workspaces;

use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\PracticeMember;

/**
 * The doctor whose profile the practice is (doctor_profiles.user_id) always stays its owner: a
 * co-owner cannot demote or remove them, and they cannot leave or demote themselves. Otherwise a
 * promoted assistant could take the doctor's practice, prescriptions and BMDC identity away.
 */
final class FounderGuard
{
    public static function isFounder(PracticeMember $member): bool
    {
        return DoctorProfile::query()
            ->whereKey($member->practice_doctor_id)
            ->where('user_id', $member->user_id)
            ->exists();
    }

    /** @throws ActionRefused */
    public static function assertNotFounder(PracticeMember $member): void
    {
        if (self::isFounder($member)) {
            throw new ActionRefused('app.staff.errors.founder');
        }
    }
}
