<?php

namespace Database\Factories;

use App\Models\PaymentSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentSetting>
 */
class PaymentSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => 1,
            'bank_enabled' => true,
            'bank_name' => 'Bank Uji',
            'account_number' => '1234567890',
            'account_holder' => 'SiklusKita Uji',
            'qris_enabled' => false,
        ];
    }
}
