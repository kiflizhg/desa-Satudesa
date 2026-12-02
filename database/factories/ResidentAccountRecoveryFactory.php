<?php

namespace Database\Factories;

use App\Models\ResidentAccountRecovery;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ResidentAccountRecovery>
 */
class ResidentAccountRecoveryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'new_email' => fake()->unique()->safeEmail(),
            'new_password' => fake()->password(16, 24),
            'status' => 'pending',
            'submitted_at' => now(),
        ];
    }
}
