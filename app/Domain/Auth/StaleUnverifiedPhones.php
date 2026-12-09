<?php

namespace App\Domain\Auth;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Deletes phone accounts nobody verified in time (User::scopeStaleUnverifiedPhone). The delete
 * re-applies the scope, so an account verified (or given a membership) after it was read survives.
 */
final class StaleUnverifiedPhones
{
    /** @param  'signup'|'schedule'  $trigger */
    public static function delete(User $candidate, string $trigger): bool
    {
        return DB::transaction(function () use ($candidate, $trigger) {
            $deleted = User::query()->whereKey($candidate->getKey())->staleUnverifiedPhone()->delete();

            if ($deleted !== 1) {
                return false;
            }

            Audit::record(AuditAction::UserUnverifiedPhonePurged, $candidate, ['trigger' => $trigger]);

            return true;
        });
    }
}
