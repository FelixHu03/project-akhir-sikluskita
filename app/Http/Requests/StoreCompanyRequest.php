<?php

namespace App\Http\Requests;

use App\Models\CompanyRequest;
use Illuminate\Foundation\Http\FormRequest;

class StoreCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', CompanyRequest::class) === true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'contract_period' => ['required', 'in:monthly,annual'],
            'service_address' => ['required', 'string', 'max:500'],
            'estimated_volume_kg' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:1000000'],
            'pickups_per_week' => ['required', 'integer', 'between:1,7'],
            'waste_types' => ['required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
