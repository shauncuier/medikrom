<?php

namespace App\Domain\Chambers\Models;

use App\Domain\Chambers\ScheduleMode;
use App\Domain\Tenancy\BelongsToTenant;
use Database\Factories\ChamberScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One weekly sitting: weekday (Carbon numbering, 0 = Sunday … 6 = Saturday) and local Asia/Dhaka
 * HH:MM times on the same day. `HH:MM` strings compare correctly as text, so overlap checks use them as is.
 *
 * @property string $id
 * @property string|null $organization_id
 * @property string|null $practice_doctor_id
 * @property string $doctor_chamber_id
 * @property int $weekday
 * @property string $start_time
 * @property string $end_time
 * @property ScheduleMode $mode
 * @property int|null $slot_minutes
 * @property int $capacity
 * @property int|null $online_serials
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read DoctorChamber $doctorChamber
 */
#[Fillable(['doctor_chamber_id', 'weekday', 'start_time', 'end_time', 'mode', 'slot_minutes', 'capacity', 'online_serials'])]
#[UseFactory(ChamberScheduleFactory::class)]
class ChamberSchedule extends Model
{
    /** @use HasFactory<ChamberScheduleFactory> */
    use BelongsToTenant, HasFactory, HasUuids;

    protected $attributes = [
        'mode' => 'serial',
    ];

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'mode' => ScheduleMode::class,
            'slot_minutes' => 'integer',
            'capacity' => 'integer',
            'online_serials' => 'integer',
        ];
    }

    /** @return BelongsTo<DoctorChamber, $this> */
    public function doctorChamber(): BelongsTo
    {
        return $this->belongsTo(DoctorChamber::class);
    }

    /** Same weekday and the times overlap; touching ends (one ends 17:00, the next starts 17:00) do not. */
    public function overlaps(int $weekday, string $startTime, string $endTime): bool
    {
        return $this->weekday === $weekday && $this->start_time < $endTime && $startTime < $this->end_time;
    }
}
