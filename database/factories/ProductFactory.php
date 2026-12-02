<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->words(3, true),
            'description' => fake()->paragraph(),
            'seller_name' => fake()->name(),
            'phone' => '081234567890',
            'address' => fake()->address(),
            'price' => 25000,
            'unit' => 'bungkus',
            'is_public' => true,
        ];
    }
}
