<?php

namespace Database\Factories;

use App\Domain\Organizations\Models\Organization;
use App\Domain\Organizations\OrganizationType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company().' Clinic',
            'type' => OrganizationType::Clinic,
            'is_active' => true,
            'is_demo' => false,
        ];
    }
}
