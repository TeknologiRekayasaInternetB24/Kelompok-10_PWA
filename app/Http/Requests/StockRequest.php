<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockRequest extends FormRequest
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
            'stok_awal' => ['required', 'integer', 'min:1', 'max:1000'],
            'terbuang' => ['required', 'integer', 'min:0', 'lte:stok_awal'],
            'alasan_terbuang' => [
                'nullable',
                'string',
                'max:255',
                Rule::requiredIf(fn (): bool => (int) $this->input('terbuang', 0) > 0),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal.required' => 'Tanggal stok wajib diisi.',
            'stok_awal.required' => 'Stok awal wajib diisi.',
            'stok_awal.min' => 'Stok awal minimal 1 ekor.',
            'terbuang.lte' => 'Jumlah terbuang tidak boleh melebihi stok awal.',
            'alasan_terbuang.required' => 'Alasan terbuang wajib diisi jika ada bebek terbuang.',
        ];
    }
}
