<?php

namespace App\Domain\Chambers\Actions;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Chambers\Models\ChamberSchedule;
use App\Domain\Chambers\Models\DoctorChamber;
use App\Domain\Chambers\ScheduleOverlap;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Workspaces\ActionRefused;
use Illuminate\Support\Facades\DB;

/**
 * Archive hides a chamber from booking and frees its hours for other chambers; its schedules stay.
 * Restoring re-checks those schedules against the doctor's other chambers.
 */
final class ArchiveChamber
{
    public function archive(DoctorChamber $doctorChamber): void
    {
        DB::transaction(function () use ($doctorChamber) {
            $chamber = $doctorChamber->chamber;

            if ($chamber->isArchived()) {
                return;
            }

            $chamber->forceFill(['archived_at' => now()])->save();
            Audit::record(AuditAction::ChamberArchived, $chamber);
        });
    }

    /** @throws ActionRefused naming the first clash */
    public function restore(DoctorChamber $doctorChamber): void
    {
        DB::transaction(function () use ($doctorChamber) {
            DoctorProfile::query()->lockForUpdate()->findOrFail($doctorChamber->doctor_profile_id);
            $chamber = $doctorChamber->chamber()->firstOrFail();

            if (! $chamber->isArchived()) {
                return;
            }

            ScheduleOverlap::assertFree(
                $doctorChamber->doctorProfile,
                array_values($doctorChamber->schedules()->get()
                    ->map(fn (ChamberSchedule $schedule) => ['weekday' => $schedule->weekday, 'start_time' => $schedule->start_time, 'end_time' => $schedule->end_time])
                    ->all()),
            );

            $chamber->forceFill(['archived_at' => null])->save();
            Audit::record(AuditAction::ChamberRestored, $chamber);
        });
    }
}
