<?php

namespace Database\Factories;

use App\Models\CompanyOffer;
use App\Models\CompanyRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompanyOffer>
 */
class CompanyOfferFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_request_id' => CompanyRequest::factory(),
            'version' => 1,
            'company_name' => fake()->company(),
            'service_name' => 'Layanan pengelolaan sampah perusahaan',
            'amount' => 2500000,
            'duration_months' => 1,
            'provider' => 'manual',
            'instructions' => ['bank_transfer' => ['bank_name' => 'Bank Uji', 'account_number' => '123456', 'account_holder' => 'SiklusKita']],
            'terms' => 'Penjemputan tiga kali per minggu sesuai kesepakatan.',
            'created_by' => User::factory()->state(['role' => 'admin', 'status' => 'approved']),
            'created_by_name' => fake()->name(),
            'created_by_email' => fake()->safeEmail(),
            'created_by_role' => 'admin',
        ];
    }
}
