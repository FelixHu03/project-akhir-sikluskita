<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\PaymentSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PaymentSubmission>
 */
class PaymentSubmissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory()->state(['status' => 'pending']),
            'payment_method' => 'bank_transfer',
            'payer_name' => fake()->name(),
            'proof_path' => 'payment-proofs/'.Str::uuid().'.png',
            'proof_mime' => 'image/png',
            'status' => 'pending',
        ];
    }
}
