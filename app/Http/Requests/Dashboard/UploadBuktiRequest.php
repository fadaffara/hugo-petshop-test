<?php

namespace App\Http\Requests\Dashboard;

use Illuminate\Foundation\Http\FormRequest;

class UploadBuktiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'bukti' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Pilih foto bukti transfer terlebih dahulu.',
            'file' => 'Bukti transfer harus berupa file foto.',
            'image' => 'Bukti transfer harus berupa gambar (JPG, PNG, atau WebP).',
            'mimes' => 'Format bukti transfer harus JPG, PNG, atau WebP.',
            'max' => 'Ukuran foto maksimal 8 MB.',
            'uploaded' => 'Foto gagal diunggah. Periksa ukuran file (maksimal 8 MB), lalu coba lagi.',
        ];
    }
}
