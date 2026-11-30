<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['status' => 'approved']),
            'payment_id' => fn (array $attributes) => Payment::factory()->create([
                'user_id' => $attributes['user_id'], 'status' => 'approved',
            ])->id,
            'plan' => 'basic',
            'service_name' => 'Paket Basic — 1 bulan',
            'starts_at' => now(),
            'ends_at' => now()->addMonthNoOverflow(),
        ];
    }
}
