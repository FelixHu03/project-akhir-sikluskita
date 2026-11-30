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
            'name' => fake()->words(3, true),
            'category' => 'Home & Living',
            'image' => 'products/example.webp',
            'price' => 15000,
            'unit' => 'pcs',
            'description' => fake()->sentence(),
            'detail' => fake()->paragraph(),
            'sort_order' => 0,
            'featured_position' => null,
            'is_active' => true,
            'stock' => 100,
        ];
    }
}
