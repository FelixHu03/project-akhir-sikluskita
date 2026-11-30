<?php

namespace Database\Factories;

use App\Models\AutoSlider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AutoSlider>
 */
class AutoSliderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(),
            'image' => 'auto-sliders/example.webp',
            'link' => null,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
