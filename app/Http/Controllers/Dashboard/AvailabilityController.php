<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\ScheduleClosure;
use App\Models\ScheduleSetting;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Endpoint JSON read-only untuk menampilkan sisa kuota secara real-time di form reservasi pelanggan.
 * Pengecekan yang mengikat tetap dilakukan ulang di ReservationService saat reservasi disimpan.
 */
class AvailabilityController extends Controller
{
    public function slotGrooming(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                'before_or_equal:' . now()->addDays((int) config('hugo.booking.maks_hari_ke_depan'))->toDateString(),
            ],
        ]);

        return response()->json([
            'tanggal' => $data['tanggal'],
            'libur' => ScheduleClosure::catatanTutup($data['tanggal']),
            'slots' => ScheduleSetting::slotGroomingTersedia($data['tanggal'])->all(),
        ]);
    }

    /** Jenis hewan diturunkan dari anabul milik pelanggan (pet_id), bukan dari input bebas. */
    public function kandang(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pet_id' => ['required', 'integer', Rule::exists('pets', 'id')->where('user_id', $request->user()->id)],
            'check_in' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                'before_or_equal:' . now()->addDays((int) config('hugo.booking.maks_hari_ke_depan'))->toDateString(),
            ],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
        ]);

        $pet = $request->user()->pets()->findOrFail($data['pet_id']);

        if (! $pet->bisaPetHotel()) {
            return response()->json([
                'tersedia' => false,
                'pesan' => 'Pet Hotel hanya untuk kucing dan anjing.',
            ]);
        }

        $maks = (int) config('hugo.booking.maks_malam');
        $malam = (int) Carbon::parse($data['check_in'])->diffInDays(Carbon::parse($data['check_out']));

        if ($malam > $maks) {
            throw ValidationException::withMessages(['check_out' => "Maksimal {$maks} malam per reservasi."]);
        }

        $jenis = $pet->jenis_hewan;
        $perMalam = ScheduleSetting::kuotaKandangPerMalam($jenis, $data['check_in'], $data['check_out']);

        $kapasitas = (int) ($perMalam->first()['kapasitas'] ?? 0);
        $malamPenuh = $perMalam->firstWhere('sisa', 0);

        $liburIn = ScheduleClosure::catatanTutup($data['check_in']);
        $liburOut = ScheduleClosure::catatanTutup($data['check_out']);

        $pesan = null;
        if ($kapasitas < 1) {
            $pesan = "Pet Hotel untuk {$jenis} belum tersedia.";
        } elseif ($liburIn) {
            $pesan = 'Toko tutup pada ' . Format::tanggal($data['check_in']) . " ({$liburIn}). Pilih tanggal check-in lain.";
        } elseif ($liburOut) {
            $pesan = 'Toko tutup pada ' . Format::tanggal($data['check_out']) . " ({$liburOut}). Pilih tanggal check-out lain.";
        } elseif ($malamPenuh) {
            $pesan = "Kandang {$jenis} penuh pada " . Format::tanggal($malamPenuh['tanggal']) . '. Ubah tanggal menginap.';
        }

        return response()->json([
            'jenis_hewan' => $jenis,
            'check_in' => $data['check_in'],
            'check_out' => $data['check_out'],
            'malam' => $perMalam->count(),
            'sisa' => (int) $perMalam->min('sisa'),
            'tersedia' => $pesan === null,
            'pesan' => $pesan,
        ]);
    }
}
