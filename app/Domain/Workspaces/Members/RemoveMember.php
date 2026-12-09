<?php

namespace App\Domain\Workspaces\Members;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Workspaces\ActionRefused;
use App\Domain\Workspaces\FounderGuard;
use App\Domain\Workspaces\LastOwnerGuard;
use Illuminate\Support\Facades\DB;

/**
 * Removing the membership row is enough to cut access: ResolveTenant reads memberships fresh on
 * every request, so the next request for this workspace gets 404.
 */
final class RemoveMember
{
    /**
     * @param  'removed'|'left'  $reason
     *
     * @throws ActionRefused
     */
    public function __invoke(PracticeMember $member, string $reason): void
    {
        DB::transaction(function () use ($member, $reason) {
            FounderGuard::assertNotFounder($member);
            LastOwnerGuard::assertNotLastOwner($member);

            $member->delete();

            Audit::record(AuditAction::WorkspaceMemberRemoved, null, [
                'member_id' => $member->id,
                'user_id' => $member->user_id,
                'role' => $member->role->value,
                'reason' => $reason,
            ]);
        });
    }
}
