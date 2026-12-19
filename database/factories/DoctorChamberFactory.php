<?php

namespace Database\Factories;

use App\Domain\Chambers\Models\Chamber;
use App\Domain\Chambers\Models\DoctorChamber;
use App\Domain\Doctors\Models\DoctorProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Use ->forPractice($practice): the practice's doctor sits at a new chamber of that practice.
 *
 * @extends Factory<DoctorChamber>
 */
class DoctorChamberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'fee' => 800,
            'follow_up_fee' => 500,
        ];
    }

    public function forPractice(DoctorProfile $practice, ?Chamber $chamber = null): static
    {
        return $this->state(fn () => [
            'practice_doctor_id' => $practice->id,
            'doctor_profile_id' => $practice->id,
            'chamber_id' => $chamber->id ?? Chamber::factory()->forPractice($practice)->create()->id,
        ]);
    }
}
