<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Discount;
use App\Models\Family;
use Illuminate\Database\Eloquent\Factories\Factory;

class DiscountFactory extends Factory
{
    protected $model = Discount::class;

    public function definition(): array
    {
        return ['client_id' => Client::factory(), 'family_id' => Family::factory(), 'percentage' => 10];
    }
}
