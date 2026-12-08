<?php

namespace App\Http\Requests\Dashboard;

use App\Models\Pet;
use App\Support\PesanValidasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dipakai untuk tambah dan ubah profil anabul. Kepemilikan dicek di controller.
 * Nama boleh sama dengan anabul lain (pelanggan bisa punya dua kucing bernama sama).
 */
class PetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** "3,5" => "3.5" supaya penulisan desimal ala Indonesia tetap diterima. */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('berat_kg'))) {
            $this->merge(['berat_kg' => str_replace(',', '.', trim($this->input('berat_kg')))]);
        }
    }

    public function rules(): array
    {
        return [
            'nama_hewan' => ['required', 'string', 'max:80'],
            'jenis_hewan' => ['required', Rule::in(array_keys(Pet::JENIS))],
            'ras' => ['nullable', 'string', 'max:100'],
            'umur' => ['nullable', 'string', 'max:50'],
            'berat_kg' => ['required', 'numeric', 'min:0.1', 'max:150', 'decimal:0,2'],
            'status_vaksin' => ['required', Rule::in(array_keys(Pet::VAKSIN))],
            'catatan_kebiasaan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return PesanValidasi::id() + [
            'berat_kg.decimal' => 'Berat badan maksimal 2 angka di belakang koma, misalnya 3.5 atau 12.25.',
            'jenis_hewan.in' => 'Pilih Kucing atau Anjing.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_hewan' => 'Nama hewan',
            'jenis_hewan' => 'Jenis hewan',
            'ras' => 'Ras',
            'umur' => 'Umur',
            'berat_kg' => 'Berat badan',
            'status_vaksin' => 'Status vaksin',
            'catatan_kebiasaan' => 'Catatan kebiasaan',
        ];
    }
}
