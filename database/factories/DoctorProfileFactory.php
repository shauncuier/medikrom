<?php

namespace Database\Factories;

use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\VerificationStatus;
use App\Domain\Workspaces\BmdcNumber;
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

    /** A doctor who entered a BMDC number (onboarding always asks for one). */
    public function registered(?string $bmdcNumber = null): static
    {
        return $this->state(function () use ($bmdcNumber) {
            $number = BmdcNumber::normalize($bmdcNumber ?? 'A-'.fake()->unique()->numerify('1#####'));

            return ['bmdc_number' => $number, 'bmdc_key' => BmdcNumber::key($number)];
        });
    }

    public function verified(): static
    {
        return $this->registered()->state(fn () => [
            'verification_status' => VerificationStatus::Verified,
            'verified_at' => now(),
        ]);
    }
}
