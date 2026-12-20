<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PostFactory extends Factory
{
    public function definition(): array
    {
        return ['title' => fake()->sentence(), 'slug' => fake()->unique()->slug(), 'body' => fake()->paragraphs(5, true), 'excerpt' => fake()->sentence(), 'category_id' => Category::factory(), 'user_id' => User::factory(), 'status' => 'published', 'published_at' => now(), 'feature_image' => 'https://picsum.photos/seed/'.fake()->uuid().'/1200/760'];
    }
}
