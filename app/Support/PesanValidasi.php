<?php

namespace App\Support;

/** Pesan validasi berbahasa Indonesia (proyek ini tidak memakai paket lang/id). */
class PesanValidasi
{
    public static function id(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute tidak valid.',
            'integer' => ':attribute harus berupa angka bulat.',
            'numeric' => ':attribute harus berupa angka.',
            'boolean' => ':attribute tidak valid.',
            'in' => ':attribute tidak valid.',
            'exists' => ':attribute tidak ditemukan.',
            'unique' => ':attribute sudah dipakai.',
            'date_format' => 'Format :attribute tidak valid.',
            'min.string' => ':attribute minimal :min karakter.',
            'max.string' => ':attribute maksimal :max karakter.',
            'min.numeric' => ':attribute minimal :min.',
            'max.numeric' => ':attribute maksimal :max.',
            'image' => ':attribute harus berupa gambar (JPG, PNG, atau WebP).',
            'mimes' => 'Format :attribute harus JPG, PNG, atau WebP.',
            'max.file' => ':attribute maksimal :max KB.',
            'uploaded' => ':attribute gagal diunggah. Periksa ukuran file.',
        ];
    }
}
