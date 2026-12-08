<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\Tariff;
use Illuminate\Database\Eloquent\Factories\Factory;

class QuoteLineFactory extends Factory
{
    protected $model = QuoteLine::class;

    public function definition(): array
    {
        return ['quote_id' => Quote::factory(), 'line_number' => 1, 'article_id' => Article::factory(), 'tariff_id' => fn (array $attributes) => Tariff::factory()->create(['reference' => Article::findOrFail($attributes['article_id'])->reference, 'price' => 150])->id, 'reference' => 'TEST-ART', 'designation' => 'Test article', 'quantity' => 2, 'unit_price' => 150, 'discount_percent' => 10, 'tax_rate' => 20];
    }
}
