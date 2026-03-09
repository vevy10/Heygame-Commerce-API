<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'name' => 'required|string|max:255',
            'barcode' => [
                'required',
                'string',
                'max:255',
                Rule::unique(Product::class, 'barcode')->ignore($product),
            ],
            'type' => 'required|string|in:fps,rpg,rts,sports',
            'quantity' => 'required|integer|min:0',
            'price_without_vat' => 'required|numeric|min:0',
            'price_with_vat' => 'required|numeric|min:0|gte:price_without_vat',
        ];
    }
}
