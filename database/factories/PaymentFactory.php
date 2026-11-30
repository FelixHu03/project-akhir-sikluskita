<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => 'SK-'.Str::ulid(),
            'user_id' => User::factory()->state(['status' => 'approved']),
            'service_name' => 'Paket Basic — 1 bulan',
            'plan' => 'basic',
            'amount' => 20000,
            'status' => 'unpaid',
            'provider' => 'manual',
            'duration_months' => 1,
            'instructions' => [
                'bank_transfer' => [
                    'label' => 'Transfer bank',
                    'bank_name' => 'Bank Uji',
                    'account_number' => '1234567890',
                    'account_holder' => 'SiklusKita Uji',
                ],
            ],
        ];
    }
}
