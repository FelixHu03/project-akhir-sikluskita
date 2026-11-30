<?php

namespace App\Http\Requests;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;

class CreateInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', Payment::class) === true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'service_name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1000', 'max:1000000000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'provider' => ['nullable', 'in:manual,midtrans'],
            'duration_months' => ['nullable', 'integer', 'min:1', 'max:12'],
        ];
    }
}
