<?php

namespace App\Domain\Doctors\Actions;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Doctors\Models\DoctorLeave;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Workspaces\ActionRefused;
use App\Support\Time;
use Illuminate\Support\Facades\DB;

/**
 * The doctor's leave (inclusive local dates). Ranges may not overlap. Removing leave that has started
 * keeps the days already taken: it ends the leave yesterday instead.
 */
final class ManageLeave
{
    /** @throws ActionRefused */
    public function add(DoctorProfile $doctor, string $startsOn, string $endsOn, ?string $reason, bool $notifyPatients): DoctorLeave
    {
        return DB::transaction(function () use ($doctor, $startsOn, $endsOn, $reason, $notifyPatients) {
            DoctorProfile::query()->lockForUpdate()->findOrFail($doctor->id);

            $overlaps = DoctorLeave::query()
                ->where('doctor_profile_id', $doctor->id)
                ->where('starts_on', '<=', $endsOn)
                ->where('ends_on', '>=', $startsOn)
                ->exists();

            if ($overlaps) {
                throw new ActionRefused('app.leave.overlap');
            }

            $leave = DoctorLeave::create([
                'doctor_profile_id' => $doctor->id,
                'starts_on' => $startsOn,
                'ends_on' => $endsOn,
                'reason' => $reason,
                'notify_patients' => $notifyPatients,
            ]);

            Audit::record(AuditAction::DoctorLeaveAdded, $leave, ['days' => (int) $leave->starts_on->diffInDays($leave->ends_on) + 1]);

            return $leave;
        });
    }

    /** @throws ActionRefused */
    public function remove(DoctorLeave $leave): void
    {
        $today = Time::local(now())->toDateString();

        if ($leave->ends_on->toDateString() < $today) {
            throw new ActionRefused('app.leave.past');
        }

        DB::transaction(function () use ($leave, $today) {
            if ($leave->starts_on->toDateString() < $today) {
                $leave->forceFill(['ends_on' => Time::local(now())->subDay()->toDateString()])->save();
                Audit::record(AuditAction::DoctorLeaveRemoved, $leave, ['shortened' => true]);

                return;
            }

            $leave->delete();
            Audit::record(AuditAction::DoctorLeaveRemoved, $leave, ['shortened' => false]);
        });
    }
}
