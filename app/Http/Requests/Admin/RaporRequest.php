<?php

namespace App\Http\Requests\Admin;

use App\Models\Reservation;
use App\Models\TreatmentRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Form Rapor Perawatan. aksi = draf (semua boleh kosong) | kirim (pengamatan + minimal 1 tindakan wajib).
 */
class RaporRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Reservation $r */
        $r = $this->route('reservasi');

        return $this->user() !== null
            && in_array($r->status, [Reservation::STATUS_CONFIRMED, Reservation::STATUS_IN_PROGRESS, Reservation::STATUS_COMPLETED], true);
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(
            redirect()->route('admin.rapor.index', ['r' => $this->route('reservasi')->id])
                ->with('galat', 'Rapor hanya bisa diisi untuk reservasi yang sudah disetujui, sedang dirawat, atau selesai.')
        );
    }

    public function mengirim(): bool
    {
        return $this->input('aksi') === 'kirim';
    }

    public function rules(): array
    {
        return [
            'aksi' => ['required', 'in:draf,kirim'],
            'pengamatan' => ['nullable', 'array'],
            'pengamatan.*' => ['nullable', 'string', 'max:60'],
            'catatan_fisik_awal' => ['nullable', 'string', 'max:2000'],
            'checklist_selesai' => ['nullable', 'array', 'max:60'],
            'checklist_selesai.*' => ['string', 'max:150', 'distinct'],
            'tindakan_tambahan' => ['nullable', 'string', 'max:2000'],
            'catatan_akhir_groomer' => ['nullable', 'string', 'max:2000'],
            'saran_perawatan_rumah' => ['nullable', 'string', 'max:2000'],
            'foto_sebelum' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'foto_after' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'foto_tambahan' => ['nullable', 'array', 'max:' . TreatmentRecord::MAKS_FOTO_TAMBAHAN],
            'foto_tambahan.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'hapus_foto_sebelum' => ['nullable', 'boolean'],
            'hapus_foto_after' => ['nullable', 'boolean'],
            'hapus_tambahan' => ['nullable', 'array'],
            'hapus_tambahan.*' => ['string'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if (! $this->mengirim() || $v->errors()->isNotEmpty()) {
                return;
            }

            $adaPengamatan = collect((array) $this->input('pengamatan'))->filter(fn ($x) => filled($x))->isNotEmpty();
            if (! $adaPengamatan && blank($this->input('catatan_fisik_awal'))) {
                $v->errors()->add('pengamatan', 'Isi minimal satu pengamatan (atau catatan pengamatan) sebelum mengirim rapor.');
            }

            if (empty($this->input('checklist_selesai')) && blank($this->input('tindakan_tambahan'))) {
                $v->errors()->add('checklist_selesai', 'Centang minimal satu tindakan atau isi tindakan tambahan sebelum mengirim rapor.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'string' => ':attribute tidak valid.',
            'max.string' => ':attribute maksimal :max karakter.',
            'max.array' => ':attribute maksimal :max.',
            'image' => ':attribute harus berupa gambar (JPG, PNG, atau WebP).',
            'mimes' => 'Format :attribute harus JPG, PNG, atau WebP.',
            'max.file' => 'Ukuran :attribute maksimal 8 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'catatan_fisik_awal' => 'Catatan pengamatan',
            'checklist_selesai' => 'Checklist tindakan',
            'tindakan_tambahan' => 'Tindakan tambahan',
            'catatan_akhir_groomer' => 'Catatan untuk pemilik',
            'saran_perawatan_rumah' => 'Saran perawatan di rumah',
            'foto_sebelum' => 'Foto sebelum',
            'foto_after' => 'Foto sesudah',
            'foto_tambahan' => 'Foto tambahan',
            'foto_tambahan.*' => 'Foto tambahan',
        ];
    }
}
