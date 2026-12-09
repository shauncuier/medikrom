<?php

namespace App\Domain\Workspaces;

use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Doctors\PracticeRole;

/**
 * A practice always keeps at least one PRACTICE_OWNER: the last one cannot leave, be removed or
 * be demoted. Call inside the transaction that makes the change; the owner rows are locked
 * where the database supports it (PostgreSQL), so two owners cannot demote each other at once.
 */
final class LastOwnerGuard
{
    /** @throws ActionRefused */
    public static function assertNotLastOwner(PracticeMember $member): void
    {
        if ($member->role !== PracticeRole::Owner) {
            return;
        }

        $owners = PracticeMember::query()
            ->where('practice_doctor_id', $member->practice_doctor_id)
            ->where('role', PracticeRole::Owner->value)
            ->lockForUpdate()
            ->pluck('id');

        if ($owners->reject(fn (string $id) => $id === $member->id)->isEmpty()) {
            throw new ActionRefused('app.staff.errors.last_owner');
        }
    }
}
