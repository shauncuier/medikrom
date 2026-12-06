<?php

namespace Database\Factories;

use App\Domain\Doctors\Models\DoctorProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DoctorProfile>
 */
class DoctorProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'display_name' => 'Dr. '.fake()->name(),
            'is_demo' => false,
        ];
    }
}
