<?php

namespace App\Http\Requests;

use App\Models\ProductOrder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreProductOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', ProductOrder::class) === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'request_key' => ['required', 'uuid'],
            'unit' => ['required', 'in:pcs,lusin'],
            'quantity' => ['required', 'integer', 'between:1,10000'],
            'expected_price' => ['required', 'integer', 'min:1'],
            'expected_unit' => ['required', 'in:pcs,lusin'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s\-()]{7,28}$/D'],
            'recipient_address' => ['required', 'string', 'max:500'],
        ];
    }
}
