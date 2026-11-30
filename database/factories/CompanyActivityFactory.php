<?php

namespace Database\Factories;

use App\Models\CompanyActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompanyActivity>
 */
class CompanyActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_user_id' => User::factory()->business()->state(['status' => 'approved']),
            'company_name' => fake()->company(),
            'actor_id' => User::factory()->state(['role' => 'admin', 'status' => 'approved']),
            'actor_name' => fake()->name(),
            'actor_email' => fake()->safeEmail(),
            'actor_role' => 'admin',
            'action' => 'invoice_created',
            'details' => ['amount' => 2500000],
        ];
    }
}
