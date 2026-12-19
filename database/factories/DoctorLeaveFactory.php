<?php

namespace Database\Factories;

use App\Domain\Doctors\Models\DoctorLeave;
use App\Domain\Doctors\Models\DoctorProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Use ->forPractice($practice): leave of the practice's doctor.
 *
 * @extends Factory<DoctorLeave>
 */
class DoctorLeaveFactory extends Factory
{
    public function definition(): array
    {
        $start = now('Asia/Dhaka')->addWeeks(2);

        return [
            'starts_on' => $start->toDateString(),
            'ends_on' => $start->addDays(4)->toDateString(),
            'reason' => null,
            'notify_patients' => true,
        ];
    }

    public function forPractice(DoctorProfile $practice): static
    {
        return $this->state(['practice_doctor_id' => $practice->id, 'doctor_profile_id' => $practice->id]);
    }

    public function between(string $startsOn, string $endsOn): static
    {
        return $this->state(['starts_on' => $startsOn, 'ends_on' => $endsOn]);
    }
}
