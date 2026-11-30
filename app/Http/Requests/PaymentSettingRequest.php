<?php

namespace App\Http\Requests;

use App\Models\PaymentSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', PaymentSetting::class) === true;
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'bank_enabled' => ['required', 'boolean'],
            'bank_name' => ['nullable', Rule::requiredIf($this->boolean('bank_enabled')), 'string', 'max:255'],
            'account_number' => ['nullable', Rule::requiredIf($this->boolean('bank_enabled')), 'string', 'regex:/^[0-9 -]+$/', 'max:50'],
            'account_holder' => ['nullable', Rule::requiredIf($this->boolean('bank_enabled')), 'string', 'max:255'],
            'qris_enabled' => ['required', 'boolean'],
            'qris_merchant' => ['nullable', Rule::requiredIf($this->boolean('qris_enabled')), 'string', 'max:255'],
            'qris_file' => [
                Rule::requiredIf($this->boolean('qris_enabled') && ! PaymentSetting::query()->find(1)?->qris_image),
                'nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120', 'dimensions:max_width=4096,max_height=4096',
            ],
        ];
    }
}
