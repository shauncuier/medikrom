<?php

namespace Database\Factories;

use App\Domain\Chambers\Models\ChamberSchedule;
use App\Domain\Chambers\Models\DoctorChamber;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * Use ->for($doctorChamber): the schedule takes its tenant from the doctor-chamber row.
 *
 * @extends Factory<ChamberSchedule>
 */
class ChamberScheduleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'weekday' => 6,
            'start_time' => '17:00',
            'end_time' => '21:00',
            'capacity' => 40,
            'online_serials' => null,
        ];
    }

    /**
     * Also copies the parent's tenant columns, so a row made inside Tenancy::system() names its tenant.
     *
     * @param  Factory<Model>|Model  $factory
     */
    public function for($factory, $relationship = null): static
    {
        $static = parent::for($factory, $relationship);

        return $factory instanceof DoctorChamber
            ? $static->state(['organization_id' => $factory->organization_id, 'practice_doctor_id' => $factory->practice_doctor_id])
            : $static;
    }

    public function on(int $weekday, string $start, string $end): static
    {
        return $this->state(['weekday' => $weekday, 'start_time' => $start, 'end_time' => $end]);
    }
}
