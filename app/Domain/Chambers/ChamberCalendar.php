<?php

namespace App\Domain\Chambers;

use App\Domain\Chambers\Models\ChamberHoliday;
use App\Domain\Chambers\Models\ChamberSchedule;
use App\Domain\Chambers\Models\DoctorChamber;
use App\Domain\Doctors\Models\DoctorLeave;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The read API `front-desk` and `online-booking` use to open sessions: is the doctor sitting at this
 * chamber on this local date, and with which schedules?
 */
final class ChamberCalendar
{
    public static function closure(DoctorChamber $doctorChamber, CarbonImmutable $date): ?ClosureReason
    {
        $day = $date->toDateString();

        return match (true) {
            $doctorChamber->chamber->isArchived() => ClosureReason::Archived,
            ChamberHoliday::query()->where('chamber_id', $doctorChamber->chamber_id)->whereDate('date', $day)->exists() => ClosureReason::Holiday,
            DoctorLeave::query()
                ->where('doctor_profile_id', $doctorChamber->doctor_profile_id)
                ->whereDate('starts_on', '<=', $day)
                ->whereDate('ends_on', '>=', $day)
                ->exists() => ClosureReason::Leave,
            default => null,
        };
    }

    /** @return Collection<int, ChamberSchedule> empty when the chamber is closed that day */
    public static function schedulesOn(DoctorChamber $doctorChamber, CarbonImmutable $date): Collection
    {
        if (self::closure($doctorChamber, $date) !== null) {
            return new Collection;
        }

        return $doctorChamber->schedules()->where('weekday', $date->dayOfWeek)->get();
    }
}
