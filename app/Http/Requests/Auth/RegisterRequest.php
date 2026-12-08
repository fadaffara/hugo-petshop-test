<?php

namespace App\Http\Requests\Auth;

use App\Support\Format;
use App\Support\PesanValidasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Registrasi pelanggan. Hanya empat isian: name, email, no_wa, password.
 * Field lain (termasuk "role") tidak pernah dibaca: lihat RegisteredUserController.
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => Str::lower(trim((string) $this->input('email'))),
            'no_wa' => Format::nomorWa((string) $this->input('no_wa')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'no_wa' => ['required', 'regex:/^628\d{8,12}$/'],
            'password' => ['required', 'string', Password::min(8)],
            'setuju' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return PesanValidasi::id() + [
            'email' => 'Format :attribute tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk.',
            'no_wa.regex' => 'No. HP tidak valid. Contoh: 0812 3456 7890.',
            'setuju.accepted' => 'Centang persetujuan Syarat & Ketentuan untuk melanjutkan.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nama',
            'email' => 'Email',
            'no_wa' => 'No. HP',
            'password' => 'Password',
        ];
    }
}
