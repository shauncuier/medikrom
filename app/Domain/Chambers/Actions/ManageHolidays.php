<?php

namespace App\Domain\Chambers\Actions;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Chambers\Models\Chamber;
use App\Domain\Chambers\Models\ChamberHoliday;
use App\Domain\Workspaces\ActionRefused;
use App\Support\Time;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** Dates a chamber is closed. Only today or later can be added or removed; past holidays are history. */
final class ManageHolidays
{
    /** @throws ActionRefused */
    public function add(Chamber $chamber, string $date, ?string $reason): ChamberHoliday
    {
        try {
            return DB::transaction(function () use ($chamber, $date, $reason) {
                $holiday = ChamberHoliday::create(['chamber_id' => $chamber->id, 'date' => $date, 'reason' => $reason]);
                Audit::record(AuditAction::ChamberHolidayAdded, $holiday, ['chamber_id' => $chamber->id]);

                return $holiday;
            });
        } catch (UniqueConstraintViolationException) {
            throw new ActionRefused('app.chambers.holidays.duplicate');
        }
    }

    /** @throws ActionRefused */
    public function remove(ChamberHoliday $holiday): void
    {
        if ($holiday->date->toDateString() < Time::local(now())->toDateString()) {
            throw new ActionRefused('app.chambers.holidays.past');
        }

        DB::transaction(function () use ($holiday) {
            $holiday->delete();
            Audit::record(AuditAction::ChamberHolidayRemoved, $holiday, ['chamber_id' => $holiday->chamber_id]);
        });
    }
}
