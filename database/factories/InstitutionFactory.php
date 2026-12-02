<?php

namespace Database\Factories;

use App\Models\Institution;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Institution>
 */
class InstitutionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(), 'slug' => fake()->unique()->slug(),
            'description' => fake()->paragraph(), 'chairperson' => fake()->name(),
            'members' => ['Ketua'], 'programs' => ['Bakti sosial'], 'is_active' => true,
        ];
    }
}
