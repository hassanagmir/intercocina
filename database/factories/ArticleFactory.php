<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Family;
use Illuminate\Database\Eloquent\Factories\Factory;

class ArticleFactory extends Factory
{
    protected $model = Article::class;

    public function definition(): array
    {
        return ['reference' => fake()->unique()->bothify('ART-????##'), 'designation' => fake()->words(4, true), 'price' => 150, 'family_id' => Family::factory(), 'category_id' => ArticleCategory::factory()];
    }
}
