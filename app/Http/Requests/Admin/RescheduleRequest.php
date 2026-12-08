<?php

namespace App\Http\Requests\Admin;

use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;

class RescheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        /** @var Reservation $reservasi */
        $reservasi = $this->route('reservasi');

        $rules = [
            'tanggal_mulai' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ];

        if ($reservasi->service->isGrooming()) {
            $rules['jam_slot'] = ['required', 'date_format:H:i'];
        } else {
            $rules['tanggal_selesai'] = ['required', 'date_format:Y-m-d', 'after:tanggal_mulai'];
        }

        return $rules;
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($v->errors()->isNotEmpty() || $this->route('reservasi')->service->isGrooming()) {
                return;
            }

            $malam = (int) \Carbon\Carbon::parse($this->input('tanggal_mulai'))
                ->diffInDays(\Carbon\Carbon::parse($this->input('tanggal_selesai')));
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
            'date_format' => 'Format :attribute tidak valid.',
            'after_or_equal' => ':attribute tidak boleh sebelum hari ini.',
            'tanggal_selesai.after' => 'Tanggal check-out harus setelah check-in.',
        ];
    }

    public function attributes(): array
    {
        return [
            'tanggal_mulai' => 'Tanggal',
            'tanggal_selesai' => 'Tanggal check-out',
            'jam_slot' => 'Jam',
        ];
    }
}
