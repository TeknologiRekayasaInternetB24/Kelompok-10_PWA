<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_forecasted' => $this->boolean('is_forecasted'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $product = $this->route('product');
        $productId = $product instanceof Product ? $product->getKey() : null;

        return [
            'nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'nama')->ignore($productId),
            ],
            'harga' => ['required', 'integer', 'min:1000'],
            'satuan' => ['required', Rule::in(['porsi', 'ekor', 'paket'])],
            'porsi_per_ekor' => ['required', 'integer', 'min:1', 'max:10'],
            'is_forecasted' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama produk wajib diisi.',
            'nama.unique' => 'Nama produk sudah dipakai.',
            'harga.required' => 'Harga produk wajib diisi.',
            'harga.min' => 'Harga produk minimal Rp1.000.',
            'satuan.required' => 'Satuan produk wajib dipilih.',
            'porsi_per_ekor.required' => 'Porsi per ekor wajib diisi.',
            'porsi_per_ekor.min' => 'Porsi per ekor minimal 1.',
        ];
    }
}
