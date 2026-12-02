<?php

namespace Database\Factories;

use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Submission>
 */
class SubmissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(), 'type' => 'pengaduan',
            'reference_number' => 'CPK-'.fake()->unique()->uuid(), 'title' => fake()->sentence(),
            'description' => fake()->paragraph(), 'category' => 'administrasi',
            'assigned_role' => 'kasi_pelayanan', 'status' => 'submitted', 'history' => [],
        ];
    }
}
