<?php

namespace App\Http\Requests;

use App\Models\Menu;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $menu = $this->route('menu');
        $menuId = $menu instanceof Menu ? $menu->getKey() : null;

        return [
            'nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('menus', 'nama')->ignore($menuId),
            ],
            'harga' => ['required', 'integer', 'min:1000'],
            'tag' => ['nullable', 'string', 'max:50'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['sometimes', 'boolean'],
            'urutan' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama menu wajib diisi.',
            'nama.unique' => 'Nama menu sudah dipakai.',
            'harga.required' => 'Harga menu wajib diisi.',
            'harga.min' => 'Harga menu minimal Rp1.000.',
            'gambar.image' => 'Foto menu harus berupa gambar.',
            'gambar.mimes' => 'Foto menu harus berformat JPG, PNG, atau WebP.',
            'gambar.max' => 'Ukuran foto menu maksimal 2 MB.',
            'urutan.required' => 'Urutan tampil wajib diisi.',
            'urutan.min' => 'Urutan tampil minimal 1.',
        ];
    }
}
