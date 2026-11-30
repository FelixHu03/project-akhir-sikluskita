<?php

namespace App\Http\Requests;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Payment::class) === true;
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'plan' => ['required', 'string', Rule::in(array_keys(config('payments.plans')))],
            'request_key' => ['nullable', 'uuid'],
            'provider' => ['nullable', 'in:manual,midtrans'],
        ];
    }
}
