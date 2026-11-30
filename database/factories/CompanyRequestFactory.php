<?php

namespace Database\Factories;

use App\Models\CompanyRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CompanyRequest>
 */
class CompanyRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => 'CQ-'.Str::ulid(),
            'user_id' => User::factory()->business()->state(['status' => 'approved']),
            'company_name' => fake()->company(),
            'contact_name' => fake()->name(),
            'contact_email' => fake()->safeEmail(),
            'contact_phone' => '081234567890',
            'contract_period' => 'monthly',
            'service_address' => fake()->address(),
            'estimated_volume_kg' => 250,
            'pickups_per_week' => 3,
            'waste_types' => 'Plastik, kertas, organik',
            'notes' => 'Penjemputan pada jam operasional kantor.',
            'status' => 'submitted',
        ];
    }
}
