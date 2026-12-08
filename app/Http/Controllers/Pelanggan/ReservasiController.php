<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\ScheduleSetting;
use App\Models\Service;
use App\Services\AlurReservasi;
use App\Services\Ketersediaan;
use App\Support\Notifikasi;
use App\Support\PesanValidasi;
use App\Support\Toko;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReservasiController extends Controller
{
    public function create(Request $request): View
    {
        $user = $request->user();
        $set = ScheduleSetting::aktif();
        $pets = $user->pets()->orderBy('nama_hewan')->get();

        return view('pelanggan.reservasi', [
            'pets' => $pets,
            'paket' => Service::aktif()->orderBy('urutan')->orderBy('id')->get()->map->untukJs()->values(),
            'awal' => [
                'layanan' => in_array($request->query('layanan'), ['grooming', 'pet_hotel'], true) ? $request->query('layanan') : 'grooming',
                'pet' => $pets->firstWhere('id', (int) $request->query('pet'))?->id ?? $pets->first()?->id,
            ],
            'jadwal' => [
                'istirahat' => [ScheduleSetting::hm($set->istirahat_mulai), ScheduleSetting::hm($set->istirahat_selesai)],
                'last_weekday' => ScheduleSetting::hm($set->last_slot_weekday),
                'last_sunday' => ScheduleSetting::hm($set->last_slot_sunday),
                'checkin' => ScheduleSetting::hm($set->checkin_mulai),
                'checkout' => ScheduleSetting::hm($set->checkout_batas),
                'ringkas' => $set->ringkasanJamBuka(),
                'maks_hari' => (int) config('hugo.booking.maks_hari_ke_depan'),
                'maks_menginap' => (int) config('hugo.booking.maks_hari_menginap'),
            ],
            'bayar' => [
                'rekening' => Toko::rekening(),
                'qris' => Toko::qrisUrl(),
                'batas_jam' => Toko::batasBayarJam(),
                'nama' => Toko::nama() . ' ' . config('hugo.kota'),
            ],
        ]);
    }

    public function slotGrooming(Request $request, Ketersediaan $k): JsonResponse
    {
        $data = $request->validate(['tanggal' => ['required', 'date_format:Y-m-d']]);
        Reservation::batalkanKedaluwarsa();

        return response()->json($k->grooming(Carbon::parse($data['tanggal'])));
    }

    public function kandang(Request $request, Ketersediaan $k): JsonResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(['kucing', 'anjing'])],
            'dari' => ['required', 'date_format:Y-m-d'],
            'hari' => ['nullable', 'integer', 'min:1', 'max:62'],
        ]);
        Reservation::batalkanKedaluwarsa();

        return response()->json(['malam' => array_values($k->petHotel(Carbon::parse($data['dari']), (int) ($data['hari'] ?? 14), $data['jenis']))]);
    }

    public function store(Request $request, AlurReservasi $alur): RedirectResponse
    {
        $user = $request->user();
        $maks = today()->addDays((int) config('hugo.booking.maks_hari_ke_depan'))->toDateString();

        $data = $request->validate([
            'service_id' => ['required', Rule::exists('services', 'id')->where('is_active', true)],
            'pet_id' => ['required', Rule::exists('pets', 'id')->where('user_id', $user->id)],
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:' . $maks],
            'jam' => ['nullable', 'date_format:H:i'],
            'tanggal_checkout' => ['nullable', 'date_format:Y-m-d', 'after:tanggal'],
            'jam_checkout' => ['nullable', 'date_format:H:i'],
            'kondisi_sehat' => ['required', 'boolean'],
            'vaksin_valid' => ['required', 'boolean'],
            'ada_kutu' => ['required', 'boolean'],
            'galak_agresif' => ['required', 'boolean'],
            'catatan_pemilik' => ['nullable', 'string', 'max:500'],
            'setuju' => ['accepted'],
            'opsi_bayar' => ['nullable', Rule::in(['dp', 'lunas'])],
            'metode_bayar' => ['nullable', Rule::in(['qris', 'transfer_bank'])],
            'bukti' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], PesanValidasi::id() + [
            'setuju.accepted' => 'Centang persetujuan syarat & ketentuan untuk melanjutkan.',
            'tanggal.after_or_equal' => 'Tanggal sudah lewat.',
            'tanggal.before_or_equal' => 'Reservasi paling jauh ' . config('hugo.booking.maks_hari_ke_depan') . ' hari ke depan.',
            'tanggal_checkout.after' => 'Tanggal check-out harus setelah check-in.',
        ], ['service_id' => 'Layanan', 'pet_id' => 'Anabul', 'tanggal' => 'Tanggal', 'jam' => 'Jam', 'tanggal_checkout' => 'Tanggal check-out', 'bukti' => 'Bukti bayar']);

        $service = Service::findOrFail($data['service_id']);
        $pet = $user->pets()->findOrFail($data['pet_id']);

        if (! $service->cocokUntuk($pet->jenis_hewan)) {
            return back()->withInput()->withErrors(['service_id' => 'Paket ini bukan untuk ' . $pet->jenis_hewan . '.']);
        }
        if ($service->isGrooming() && empty($data['jam'])) {
            return back()->withInput()->withErrors(['jam' => 'Pilih jam grooming.']);
        }
        if ($service->isPetHotel() && empty($data['tanggal_checkout'])) {
            return back()->withInput()->withErrors(['tanggal_checkout' => 'Pilih tanggal check-out.']);
        }

        $r = $alur->buat([
            'service' => $service,
            'user_id' => $user->id,
            'pet_id' => $pet->id,
            'sumber' => 'online',
            'nama_pemilik' => $user->name,
            'no_hp_pemilik' => $user->no_wa ?: '-',
            'email_pemilik' => $user->email,
            'nama_hewan' => $pet->nama_hewan,
            'jenis_hewan' => $pet->jenis_hewan,
            'jenis_kelamin' => $pet->jenis_kelamin,
            'ras' => $pet->ras,
            'umur' => $pet->umur,
            'berat_kg' => $pet->berat_kg,
            'status_vaksin' => $pet->status_vaksin,
            'tanggal' => $data['tanggal'],
            'jam' => $data['jam'] ?? null,
            'tanggal_checkout' => $data['tanggal_checkout'] ?? null,
            'jam_checkout' => $data['jam_checkout'] ?? null,
            'kondisi_sehat' => $data['kondisi_sehat'],
            'vaksin_valid' => $data['vaksin_valid'],
            'ada_kutu' => $data['ada_kutu'],
            'galak_agresif' => $data['galak_agresif'],
            'catatan_pemilik' => $data['catatan_pemilik'] ?? null,
            'opsi_bayar' => $data['opsi_bayar'] ?? 'dp',
            'metode_bayar' => $data['metode_bayar'] ?? null,
        ]);

        Notifikasi::reservasiBaru($r);

        if ($r->status === Reservation::DISETUJUI) {
            Notifikasi::disetujui($r);

            return redirect()->route('dashboard.riwayat.show', $r)->with('sukses', 'Reservasi ' . $r->nomor() . ' langsung disetujui. Sampai jumpa!');
        }

        if ($request->hasFile('bukti')) {
            $alur->unggahBukti($r, $request->file('bukti'), $data['metode_bayar'] ?? 'qris');

            return redirect()->route('dashboard.riwayat.show', $r)->with('sukses', 'Bukti bayar terkirim. Admin akan memverifikasi secepatnya.');
        }

        return redirect()->route('dashboard.riwayat.show', $r)
            ->with('info', 'Reservasi ' . $r->nomor() . ' dibuat. Upload bukti bayar sebelum ' . $r->batas_bayar_at->format('H.i') . ' agar slot tidak dilepas.');
    }
}
