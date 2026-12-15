<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SpecialDayRequest extends FormRequest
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
            'nama' => ['required', 'string', 'max:255'],
            'faktor_manual' => ['required', 'numeric', 'min:1', 'max:3'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal.required' => 'Tanggal hari khusus wajib diisi.',
            'nama.required' => 'Nama hari khusus wajib diisi.',
            'faktor_manual.required' => 'Dampak hari khusus wajib dipilih.',
            'faktor_manual.min' => 'Dampak hari khusus minimal 1,00.',
            'faktor_manual.max' => 'Dampak hari khusus maksimal 3,00.',
        ];
    }
}
