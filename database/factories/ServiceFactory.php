<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->sentence(3), 'slug' => fake()->unique()->slug(),
            'description' => fake()->paragraph(), 'requirements' => ['KTP', 'KK'],
            'processing_time' => '1 hari kerja', 'is_active' => true,
        ];
    }
}
