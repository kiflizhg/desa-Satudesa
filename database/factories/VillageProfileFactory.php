<?php

namespace Database\Factories;

use App\Models\VillageProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VillageProfile>
 */
class VillageProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Desa Cipakat', 'district' => 'Singaparna', 'regency' => 'Kabupaten Tasikmalaya',
            'province' => 'Jawa Barat', 'tagline' => fake()->sentence(), 'description' => fake()->paragraph(),
            'vision' => fake()->sentence(), 'missions' => [fake()->sentence()], 'address' => fake()->address(),
        ];
    }
}
