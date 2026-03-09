<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'barcode' => 'required|string|max:255|unique:products,barcode',
            'type' => 'required|string|in:fps,rpg,rts,sports',
            'quantity' => 'required|integer|min:0',
            'price_without_vat' => 'required|numeric|min:0',
            'price_with_vat' => 'required|numeric|min:0|gte:price_without_vat',
        ];
    }
}
