<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product instanceof Product
            ? $this->user()?->can('update', $product) === true
            : $this->user()?->can('create', Product::class) === true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'image' => [
                $this->isMethod('POST') ? 'required' : 'nullable',
                'image', 'mimes:png,jpg,jpeg,webp', 'max:5120', 'dimensions:max_width=4096,max_height=4096',
            ],
            'price' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'unit' => ['required', 'in:pcs,lusin'],
            'stock' => ['required', 'integer', 'between:0,10000000'],
            'stock_version' => [$this->route('product') instanceof Product ? 'required' : 'nullable', 'integer', 'min:0'],
            'description' => ['required', 'string', 'max:500'],
            'detail' => ['nullable', 'string', 'max:10000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
            'featured_position' => ['nullable', 'integer', 'between:1,3'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
