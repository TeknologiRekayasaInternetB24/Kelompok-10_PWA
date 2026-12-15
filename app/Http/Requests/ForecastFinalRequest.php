<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ForecastFinalRequest extends FormRequest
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
            'jumlah_final_dimasak' => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jumlah_final_dimasak.required' => 'Jumlah bebek yang dimasak wajib diisi.',
            'jumlah_final_dimasak.integer' => 'Jumlah bebek harus berupa angka bulat.',
            'jumlah_final_dimasak.min' => 'Jumlah bebek minimal 1 ekor.',
            'jumlah_final_dimasak.max' => 'Jumlah bebek maksimal 1.000 ekor.',
        ];
    }
}
