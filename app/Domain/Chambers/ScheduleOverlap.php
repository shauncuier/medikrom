<?php

namespace App\Domain\Chambers;

use App\Domain\Chambers\Models\ChamberSchedule;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Workspaces\ActionRefused;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * A doctor cannot sit in two places at once: no two schedules of the doctor's active chambers may
 * overlap on the same weekday. Callers hold a lock on the doctor profile row (lockForUpdate) while
 * checking and writing, so two parallel saves cannot both pass.
 *
 * Only the current workspace's schedules are visible; once doctors sit in organization chambers too,
 * this check must also read their other workspaces (see the chambers-schedules spec notes).
 */
final class ScheduleOverlap
{
    /**
     * @param  list<array{weekday: int, start_time: string, end_time: string}>  $sittings
     * @param  list<string>  $ignoreScheduleIds  schedules being replaced (an edit) or re-checked (a restore)
     *
     * @throws ActionRefused naming the first clash
     */
    public static function assertFree(DoctorProfile $doctor, array $sittings, array $ignoreScheduleIds = []): void
    {
        $existing = self::activeSchedules($doctor, $ignoreScheduleIds);

        foreach ($sittings as $sitting) {
            $clash = $existing->first(fn (ChamberSchedule $schedule) => $schedule->overlaps(
                $sitting['weekday'],
                $sitting['start_time'],
                $sitting['end_time'],
            ));

            if ($clash !== null) {
                throw self::refusal($clash);
            }
        }
    }

    /**
     * @param  list<string>  $ignoreScheduleIds
     * @return Collection<int, ChamberSchedule>
     */
    private static function activeSchedules(DoctorProfile $doctor, array $ignoreScheduleIds): Collection
    {
        return ChamberSchedule::query()
            ->with('doctorChamber.chamber')
            ->whereNotIn('id', $ignoreScheduleIds)
            ->whereHas('doctorChamber', fn (Builder $query) => $query
                ->where('doctor_profile_id', $doctor->id)
                ->whereHas('chamber', fn (Builder $chamber) => $chamber->whereNull('archived_at')))
            ->get();
    }

    private static function refusal(ChamberSchedule $clash): ActionRefused
    {
        return new ActionRefused('app.chambers.schedules.clash', [
            'chamber' => $clash->doctorChamber->chamber->name,
            'day' => Weekday::name($clash->weekday),
            'start' => Weekday::time($clash->start_time),
            'end' => Weekday::time($clash->end_time),
        ]);
    }
}
