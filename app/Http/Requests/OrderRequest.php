<?php

namespace App\Http\Requests;

use App\Enums\OrderType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date'],
            'tipe' => ['required', Rule::in(OrderType::values())],
            'metode_bayar' => ['required', 'string', 'max:30'],
            'pelanggan' => ['nullable', 'string', 'max:255'],
            'is_preorder' => ['sometimes', 'boolean'],
            'tanggal_pengambilan' => ['nullable', 'required_if:is_preorder,1', 'date', 'after_or_equal:tanggal'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal.required' => 'Tanggal order wajib diisi.',
            'tanggal.date' => 'Format tanggal order tidak valid.',
            'tipe.required' => 'Tipe order wajib dipilih.',
            'tipe.in' => 'Tipe order tidak dikenal.',
            'metode_bayar.required' => 'Metode bayar wajib dipilih.',
            'tanggal_pengambilan.required_if' => 'Tanggal pengambilan wajib diisi untuk pre-order.',
            'tanggal_pengambilan.after_or_equal' => 'Tanggal pengambilan tidak boleh sebelum tanggal order.',
            'items.required' => 'Tambahkan minimal satu produk ke order.',
            'items.min' => 'Tambahkan minimal satu produk ke order.',
            'items.*.product_id.required' => 'Produk pada setiap baris wajib dipilih.',
            'items.*.product_id.exists' => 'Produk yang dipilih tidak ditemukan.',
            'items.*.qty.required' => 'Jumlah pada setiap baris wajib diisi.',
            'items.*.qty.min' => 'Jumlah minimal 1.',
        ];
    }
}
