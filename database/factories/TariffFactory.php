<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\Tariff;
use Illuminate\Database\Eloquent\Factories\Factory;

class TariffFactory extends Factory
{
    protected $model = Tariff::class;

    public function definition(): array
    {
        return ['reference' => fn () => Article::factory()->create()->reference, 'title' => 'Installation', 'designation' => 'Installation per hour', 'type' => 'service', 'price' => 80];
    }
}
