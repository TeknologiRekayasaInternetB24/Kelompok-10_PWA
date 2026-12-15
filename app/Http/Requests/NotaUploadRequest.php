<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class NotaUploadRequest extends FormRequest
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
            'berkas' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'mimetypes:image/jpeg,image/png,application/pdf',
                'max:'.(int) config('catat_bebek.ocr.max_kb', 10240),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'berkas.required' => 'Pilih berkas nota terlebih dahulu.',
            'berkas.file' => 'Berkas nota gagal diunggah.',
            'berkas.uploaded' => 'Berkas nota gagal diunggah. Pastikan folder sementara PHP (upload_tmp_dir) dapat ditulis.',
            'berkas.mimes' => 'Format nota harus JPG, PNG, atau PDF.',
            'berkas.mimetypes' => 'Isi berkas tidak sesuai dengan format gambar atau PDF.',
            'berkas.max' => 'Ukuran nota maksimal 10 MB.',
        ];
    }
}
