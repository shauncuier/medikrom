<?php

namespace Database\Factories;

use App\Domain\Chambers\ChamberType;
use App\Domain\Chambers\Models\Chamber;
use App\Domain\Doctors\Models\DoctorProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Create inside Tenancy::system() with ->forPractice($practice), or inside a tenant context.
 *
 * @extends Factory<Chamber>
 */
class ChamberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Popular Diagnostic', 'Ibn Sina', 'Labaid', 'City Care']).' '.fake()->unique()->numberBetween(1, 9999),
            'type' => ChamberType::DiagnosticCentre,
            'address' => 'House '.fake()->numberBetween(1, 99).', Road '.fake()->numberBetween(1, 30),
            'district' => 'dhaka',
            'area' => 'Dhanmondi',
            'serial_phone' => '+88017'.fake()->numerify('########'),
        ];
    }

    public function forPractice(DoctorProfile $practice): static
    {
        return $this->state(['practice_doctor_id' => $practice->id]);
    }

    public function archived(): static
    {
        return $this->state(['archived_at' => now()]);
    }
}
