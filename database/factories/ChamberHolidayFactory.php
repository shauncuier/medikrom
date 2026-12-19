<?php

namespace Database\Factories;

use App\Domain\Chambers\Models\Chamber;
use App\Domain\Chambers\Models\ChamberHoliday;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * Use ->for($chamber): the holiday takes its tenant from the chamber.
 *
 * @extends Factory<ChamberHoliday>
 */
class ChamberHolidayFactory extends Factory
{
    public function definition(): array
    {
        return [
            'date' => now('Asia/Dhaka')->addWeek()->toDateString(),
            'reason' => null,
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

        return $factory instanceof Chamber
            ? $static->state(['organization_id' => $factory->organization_id, 'practice_doctor_id' => $factory->practice_doctor_id])
            : $static;
    }
}
