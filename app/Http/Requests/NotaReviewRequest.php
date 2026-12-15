<?php

namespace App\Http\Requests;

use App\Enums\OrderType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NotaReviewRequest extends FormRequest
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
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.ocr_name' => ['nullable', 'string', 'max:255'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal.required' => 'Tanggal nota wajib diisi.',
            'tanggal.date' => 'Tanggal nota tidak valid.',
            'tipe.required' => 'Tipe order wajib dipilih.',
            'tipe.in' => 'Tipe order tidak dikenal.',
            'metode_bayar.required' => 'Metode bayar wajib dipilih.',
            'items.required' => 'Tambahkan minimal satu baris menu.',
            'items.min' => 'Tambahkan minimal satu baris menu.',
            'items.*.name.required' => 'Nama menu pada setiap baris wajib diisi.',
            'items.*.qty.required' => 'Jumlah pada setiap baris wajib diisi.',
            'items.*.qty.min' => 'Jumlah minimal 1.',
        ];
    }
}
