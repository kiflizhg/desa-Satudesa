<?php

namespace Database\Factories;

use App\Models\Article;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'berita', 'title' => fake()->sentence(6), 'slug' => fake()->unique()->slug(),
            'excerpt' => fake()->sentence(), 'body' => fake()->paragraphs(3, true), 'published_at' => now(),
        ];
    }
}
