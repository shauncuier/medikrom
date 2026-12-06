<?php

namespace Database\Factories;

use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Doctors\PracticeRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PracticeMember>
 */
class PracticeMemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'practice_doctor_id' => DoctorProfile::factory(),
            'user_id' => User::factory(),
            'role' => PracticeRole::Receptionist,
        ];
    }

    public function role(PracticeRole $role): static
    {
        return $this->state(['role' => $role]);
    }
}
