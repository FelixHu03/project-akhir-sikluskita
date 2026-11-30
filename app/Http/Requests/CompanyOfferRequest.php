<?php

namespace App\Http\Requests;

use App\Models\CompanyRequest;
use Illuminate\Foundation\Http\FormRequest;

class CompanyOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('companyRequest') instanceof CompanyRequest
            && $this->user()?->can('quote', $this->route('companyRequest')) === true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'expected_offer_id' => ['present', 'nullable', 'integer'],
            'service_name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1000', 'max:1000000000'],
            'provider' => ['required', 'in:manual,midtrans'],
            'terms' => ['required', 'string', 'max:10000'],
        ];
    }
}
