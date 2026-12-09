<?php

namespace App\Domain\Workspaces\Members;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Doctors\PracticeRole;
use App\Domain\Workspaces\ActionRefused;
use App\Domain\Workspaces\FounderGuard;
use App\Domain\Workspaces\LastOwnerGuard;
use Illuminate\Support\Facades\DB;

final class ChangeRole
{
    /** @throws ActionRefused */
    public function __invoke(PracticeMember $member, PracticeRole $role): void
    {
        if ($member->role === $role) {
            return;
        }

        DB::transaction(function () use ($member, $role) {
            if ($role !== PracticeRole::Owner) {
                FounderGuard::assertNotFounder($member);
                LastOwnerGuard::assertNotLastOwner($member);
            }

            $from = $member->role;
            $member->forceFill(['role' => $role])->save();

            Audit::record(AuditAction::WorkspaceRoleChanged, $member, [
                'member_id' => $member->id,
                'user_id' => $member->user_id,
                'from' => $from->value,
                'to' => $role->value,
            ]);
        });
    }
}
