<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductOrder>
 */
class ProductOrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory()->state(['kind' => 'product', 'provider' => 'midtrans', 'midtrans_environment' => 'sandbox', 'amount' => 15000, 'duration_months' => 0]),
            'product_id' => Product::factory(),
            'user_id' => fn (array $attributes): int => Payment::findOrFail($attributes['payment_id'])->user_id,
            'product_name' => fake()->words(3, true), 'buyer_name' => fake()->name(), 'buyer_email' => fake()->safeEmail(),
            'recipient_name' => fake()->name(), 'recipient_phone' => '081234567890', 'recipient_address' => fake()->address(),
            'unit' => 'pcs', 'quantity' => 1, 'pieces' => 1, 'unit_price' => 15000, 'total' => 15000,
            'inventory_status' => 'released', 'expires_at' => now()->addMinutes(30),
        ];
    }
}
