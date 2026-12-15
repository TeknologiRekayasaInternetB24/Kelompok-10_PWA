<?php

namespace App\Http\Requests;

use App\Enums\RiskMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RiskModeRequest extends FormRequest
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
            'mode_risiko' => ['required', Rule::in(array_column(RiskMode::cases(), 'value'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mode_risiko.required' => 'Mode risiko wajib dipilih.',
            'mode_risiko.in' => 'Mode risiko tidak dikenal.',
        ];
    }
}
