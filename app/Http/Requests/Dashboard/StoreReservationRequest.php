<?php

namespace App\Http\Requests\Dashboard;

use App\Models\ScheduleSetting;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Reservasi dari dashboard pelanggan. Data pemilik dan hewan tidak dikirim dari form:
 * diambil dari akun dan profil anabul (pet_id harus milik pelanggan yang login).
 */
class StoreReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $maksHari = (int) config('hugo.booking.maks_hari_ke_depan');

        $id = $this->input('service_id');
        $service = is_numeric($id) ? Service::find((int) $id) : null;

        $rules = [
            'pet_id' => ['required', 'integer', Rule::exists('pets', 'id')->where('user_id', $this->user()->id)],
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('is_active', true)],

            'keluhan_tags' => ['nullable', 'array', 'max:12'],
            'keluhan_tags.*' => ['string', 'max:40', 'distinct'],
            'catatan_keluhan' => ['nullable', 'string', 'max:1000'],

            'tanggal_mulai' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                'before_or_equal:' . now()->addDays($maksHari)->toDateString(),
            ],
        ];

        if ($service?->isGrooming()) {
            $rules['jam_slot'] = ['required', 'date_format:H:i'];
        } elseif ($service?->isPenitipan()) {
            $rules['tanggal_selesai'] = ['required', 'date_format:Y-m-d', 'after:tanggal_mulai'];
            // Syarat penitipan wajib disetujui (vaksin 1 tahun, bebas kutu/caplak, sehat)
            $rules['setuju_syarat'] = ['accepted'];
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return; // perbaiki dulu error format, baru cek aturan bisnis
            }

            $service = Service::find((int) $this->input('service_id'));
            $pet = $this->user()->pets()->find((int) $this->input('pet_id'));

            if (! $service || ! $pet) {
                return;
            }

            if ($service->jenis_hewan !== 'semua' && $service->jenis_hewan !== $pet->jenis_hewan) {
                $v->errors()->add('service_id', "{$service->nama_paket} hanya untuk {$service->jenis_hewan}, sedangkan {$pet->nama_hewan} adalah {$pet->jenis_hewan}.");

                return;
            }

            if ($service->isGrooming()) {
                $adaSlot = ScheduleSetting::slotGrooming()
                    ->where('jam_slot', $this->input('jam_slot') . ':00')
                    ->exists();

                if (! $adaSlot) {
                    $v->errors()->add('jam_slot', 'Jam yang dipilih tidak tersedia.');
                }

                return;
            }

            if (! $pet->bisaPetHotel()) {
                $v->errors()->add('service_id', 'Pet Hotel hanya untuk kucing dan anjing.');

                return;
            }

            if (! $pet->vaksinMemenuhiPetHotel()) {
                $v->errors()->add('pet_id', "Pet Hotel mensyaratkan vaksin dalam 1 tahun terakhir, sedangkan profil {$pet->nama_hewan} tercatat belum vaksin. Perbarui profil bila sudah divaksin.");

                return;
            }

            // Tarif anjing ditentukan berat badan
            if ($pet->jenis_hewan === 'anjing' && $service->punyaHargaUkuran() && ! $pet->berat_kg) {
                $v->errors()->add('pet_id', "Lengkapi berat badan {$pet->nama_hewan} di menu Anabul Saya, karena tarif Pet Hotel anjing ditentukan berat badan.");

                return;
            }

            $malam = (int) Carbon::parse($this->input('tanggal_mulai'))
                ->diffInDays(Carbon::parse($this->input('tanggal_selesai')));
            $maks = (int) config('hugo.booking.maks_malam');

            if ($malam > $maks) {
                $v->errors()->add('tanggal_selesai', "Maksimal {$maks} malam per reservasi.");
            }
        });
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute tidak valid.',
            'integer' => ':attribute tidak valid.',
            'array' => ':attribute tidak valid.',
            'in' => ':attribute tidak valid.',
            'exists' => ':attribute tidak tersedia.',
            'distinct' => ':attribute tidak boleh ganda.',
            'max.string' => ':attribute maksimal :max karakter.',
            'max.array' => ':attribute maksimal :max pilihan.',
            'date_format' => 'Format :attribute tidak valid.',
            'after_or_equal' => ':attribute tidak boleh sebelum hari ini.',
            'before_or_equal' => ':attribute terlalu jauh. Pilih tanggal yang lebih dekat.',
            'tanggal_selesai.after' => 'Tanggal check-out harus setelah check-in.',
            'setuju_syarat.accepted' => 'Centang persetujuan syarat penitipan terlebih dahulu.',
        ];
    }

    public function attributes(): array
    {
        return [
            'pet_id' => 'Anabul',
            'service_id' => 'Paket',
            'keluhan_tags' => 'Kondisi hewan',
            'keluhan_tags.*' => 'Kondisi hewan',
            'catatan_keluhan' => 'Catatan keluhan',
            'tanggal_mulai' => 'Tanggal',
            'tanggal_selesai' => 'Tanggal check-out',
            'jam_slot' => 'Jam',
            'setuju_syarat' => 'Persetujuan syarat penitipan',
        ];
    }
}
