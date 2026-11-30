<?php

namespace App\Http\Requests;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitPaymentProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('payment') instanceof Payment
            && $this->user()?->can('submitProof', $this->route('payment')) === true;
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'payment_method' => ['required', 'string', Rule::in(array_keys($this->route('payment')->instructions))],
            'payer_name' => ['required', 'string', 'max:255'],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'proof' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120', 'dimensions:max_width=4096,max_height=4096'],
        ];
    }
}
