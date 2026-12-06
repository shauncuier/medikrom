<?php

namespace Database\Factories;

use App\Domain\Auth\Models\UserRole;
use App\Domain\Auth\PlatformRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserRole>
 */
class UserRoleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'role' => PlatformRole::Patient,
        ];
    }

    public function role(PlatformRole $role): static
    {
        return $this->state(['role' => $role]);
    }
}
