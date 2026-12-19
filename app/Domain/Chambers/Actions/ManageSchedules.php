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
 * Weekly sittings at a chamber. Every write locks the doctor profile row, then runs the overlap
 * guard, so parallel saves are checked one after another.
 */
final class ManageSchedules
{
    /**
     * One schedule per weekday, all or nothing.
     *
     * @param  array{weekdays: list<int>, start_time: string, end_time: string, capacity: int, online_serials: ?int}  $data
     * @return list<ChamberSchedule>
     *
     * @throws ActionRefused
     */
    public function add(DoctorChamber $doctorChamber, array $data): array
    {
        return DB::transaction(function () use ($doctorChamber, $data) {
            $doctor = $this->lockDoctor($doctorChamber);
            $this->refuseArchived($doctorChamber);

            $sittings = array_map(
                fn (int $weekday) => ['weekday' => $weekday, 'start_time' => $data['start_time'], 'end_time' => $data['end_time']],
                $data['weekdays'],
            );

            ScheduleOverlap::assertFree($doctor, $sittings);

            $schedules = array_map(fn (array $sitting) => ChamberSchedule::create([
                ...$sitting,
                'doctor_chamber_id' => $doctorChamber->id,
                'capacity' => $data['capacity'],
                'online_serials' => $data['online_serials'],
            ]), $sittings);

            Audit::record(AuditAction::ScheduleCreated, $doctorChamber->chamber, ['schedules' => count($schedules)]);

            return $schedules;
        });
    }

    /**
     * @param  array{weekday: int, start_time: string, end_time: string, capacity: int, online_serials: ?int}  $data
     *
     * @throws ActionRefused
     */
    public function update(ChamberSchedule $schedule, array $data): ChamberSchedule
    {
        return DB::transaction(function () use ($schedule, $data) {
            $doctorChamber = $schedule->doctorChamber;
            $doctor = $this->lockDoctor($doctorChamber);
            $this->refuseArchived($doctorChamber);

            ScheduleOverlap::assertFree(
                $doctor,
                [['weekday' => $data['weekday'], 'start_time' => $data['start_time'], 'end_time' => $data['end_time']]],
                [$schedule->id],
            );

            $schedule->fill($data)->save();

            if ($schedule->wasChanged()) {
                Audit::record(AuditAction::ScheduleUpdated, $schedule, ['weekday' => $schedule->weekday]);
            }

            return $schedule;
        });
    }

    public function delete(ChamberSchedule $schedule): void
    {
        DB::transaction(function () use ($schedule) {
            $schedule->delete();
            Audit::record(AuditAction::ScheduleDeleted, $schedule, ['weekday' => $schedule->weekday]);
        });
    }

    private function lockDoctor(DoctorChamber $doctorChamber): DoctorProfile
    {
        return DoctorProfile::query()->lockForUpdate()->findOrFail($doctorChamber->doctor_profile_id);
    }

    /** @throws ActionRefused */
    private function refuseArchived(DoctorChamber $doctorChamber): void
    {
        if ($doctorChamber->chamber()->firstOrFail()->isArchived()) {
            throw new ActionRefused('app.chambers.archived_locked');
        }
    }
}
