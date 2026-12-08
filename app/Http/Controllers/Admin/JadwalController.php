<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\ScheduleClosure;
use App\Models\ScheduleSetting;
use App\Models\Service;
use App\Services\Ketersediaan;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JadwalController extends Controller
{
    public function index(Request $request, Ketersediaan $k): View
    {
        Reservation::batalkanKedaluwarsa();
        $tab = $request->query('tab') === 'pet_hotel' ? 'pet_hotel' : 'grooming';
        $mulai = $request->filled('minggu') && preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->query('minggu'))
            ? Carbon::parse($request->query('minggu'))->startOfWeek() : today()->startOfWeek();
        $hari = collect(range(0, 6))->map(fn ($i) => $mulai->copy()->addDays($i));
        $set = ScheduleSetting::aktif();

        // Grooming: baris = gabungan semua jam slot di minggu ini
        $grooming = [];
        $jamSemua = [];
        foreach ($hari as $d) {
            $g = $k->grooming($d);
            $grooming[$d->toDateString()] = collect($g['slot'])->keyBy('jam')->all() + ['_tutup' => $g['tutup'], '_alasan' => $g['alasan']];
            $jamSemua = array_merge($jamSemua, array_column($g['slot'], 'jam'));
        }
        $jamSemua = array_values(array_unique($jamSemua));
        sort($jamSemua);

        $petHotel = [
            'kucing' => $k->petHotel($mulai, 7, 'kucing'),
            'anjing' => $k->petHotel($mulai, 7, 'anjing'),
        ];

        // Reservasi per sel untuk popover
        $reservasi = Reservation::with('service')->menahanKuota()
            ->whereDate('tanggal', '<=', $mulai->copy()->addDays(6))
            ->where(fn ($q) => $q->whereDate('tanggal', '>=', $mulai)->orWhereDate('tanggal_checkout', '>=', $mulai))
            ->get();

        $selGrooming = [];
        $selHotel = [];
        foreach ($reservasi as $r) {
            $info = ['nomor' => $r->nomor(), 'hewan' => $r->nama_hewan . ' · ' . ucfirst($r->jenis_hewan), 'paket' => $r->labelPaket(), 'status' => $r->status, 'label' => $r->labelStatus(), 'url' => route('admin.reservasi.index', ['detail' => $r->id])];
            if ($r->isGrooming()) {
                $selGrooming[$r->tanggal->toDateString() . ' ' . substr($r->jam, 0, 5)][] = $info;
            } else {
                for ($i = 0; $i < $r->jumlah_hari; $i++) {
                    $selHotel[$r->tanggal->copy()->addDays($i)->toDateString() . ' ' . $r->jenis_hewan][] = $info;
                }
            }
        }

        return view('admin.jadwal', [
            'tab' => $tab,
            'mulai' => $mulai,
            'hari' => $hari,
            'set' => $set,
            'jamSemua' => $jamSemua,
            'grooming' => $grooming,
            'petHotel' => $petHotel,
            'selGrooming' => $selGrooming,
            'selHotel' => $selHotel,
            'penutupan' => ScheduleClosure::whereNull('jam')->whereNull('jenis_hewan')->where('tutup', true)
                ->whereDate('tanggal', '>=', today())->orderBy('tanggal')->get(),
        ]);
    }

    public function kuota(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kuota_grooming_per_jam' => ['required', 'integer', 'min:1', 'max:50'],
            'durasi_slot_menit' => ['required', Rule::in([30, 45, 60, 90, 120])],
            'hari' => ['required', 'array'],
            'hari.*.buka' => ['nullable', 'boolean'],
            'hari.*.mulai' => ['required', 'date_format:H:i'],
            'hari.*.selesai' => ['required', 'date_format:H:i'],
            'istirahat_mulai' => ['nullable', 'date_format:H:i'],
            'istirahat_selesai' => ['nullable', 'date_format:H:i', 'after:istirahat_mulai'],
            'last_slot_weekday' => ['required', 'date_format:H:i'],
            'last_slot_sunday' => ['required', 'date_format:H:i'],
        ], ['istirahat_selesai.after' => 'Jam selesai istirahat harus setelah jam mulai.']);

        $jam = [];
        foreach (array_keys(ScheduleSetting::HARI) as $n) {
            $h = $data['hari'][$n] ?? [];
            if (($h['selesai'] ?? '') <= ($h['mulai'] ?? '')) {
                return back()->withErrors(['hari' => 'Jam tutup ' . ScheduleSetting::HARI[$n] . ' harus setelah jam buka.']);
            }
            $jam[(string) $n] = ['buka' => (bool) ($h['buka'] ?? false), 'mulai' => $h['mulai'], 'selesai' => $h['selesai']];
        }

        ScheduleSetting::aktif()->update([
            'kuota_grooming_per_jam' => $data['kuota_grooming_per_jam'],
            'durasi_slot_menit' => $data['durasi_slot_menit'],
            'jam_buka' => $jam,
            'istirahat_mulai' => $data['istirahat_mulai'] ?? null,
            'istirahat_selesai' => $data['istirahat_selesai'] ?? null,
            'last_slot_weekday' => $data['last_slot_weekday'],
            'last_slot_sunday' => $data['last_slot_sunday'],
        ]);
        ScheduleSetting::lupakan();

        return back()->with('sukses', 'Kuota & jam buka disimpan.');
    }

    public function kapasitas(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kapasitas_kucing' => ['required', 'integer', 'min:0', 'max:200'],
            'kapasitas_anjing' => ['required', 'integer', 'min:0', 'max:200'],
            'checkin_mulai' => ['required', 'date_format:H:i'],
            'checkout_batas' => ['required', 'date_format:H:i'],
        ]);

        ScheduleSetting::aktif()->update($data);
        ScheduleSetting::lupakan();

        return redirect()->route('admin.jadwal.index', ['tab' => 'pet_hotel'])->with('sukses', 'Kapasitas Pet Hotel disimpan.');
    }

    public function tutup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'layanan' => ['required', Rule::in(['grooming', 'pet_hotel', 'both'])],
            'alasan' => ['nullable', 'string', 'max:150'],
        ], ['tanggal.after_or_equal' => 'Tanggal sudah lewat.']);

        ScheduleClosure::updateOrCreate(
            ['tanggal' => $data['tanggal'], 'layanan' => $data['layanan'], 'jam' => null, 'jenis_hewan' => null],
            ['tutup' => true, 'alasan' => $data['alasan'] ?? null],
        );

        return back()->with('sukses', 'Tanggal ' . Carbon::parse($data['tanggal'])->locale('id')->translatedFormat('j M Y') . ' ditutup.');
    }

    public function buka(ScheduleClosure $closure): RedirectResponse
    {
        $closure->delete();

        return back()->with('sukses', 'Penutupan tanggal dibatalkan.');
    }

    /** Popover sel: ubah kuota / tutup satu slot grooming (tanggal+jam) atau satu hari kandang (tanggal+jenis). */
    public function sel(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'layanan' => ['required', Rule::in(['grooming', 'pet_hotel'])],
            'jam' => ['required_if:layanan,grooming', 'nullable', 'date_format:H:i'],
            'jenis_hewan' => ['required_if:layanan,pet_hotel', 'nullable', Rule::in(['kucing', 'anjing'])],
            'kuota' => ['required', 'integer', 'min:0', 'max:200'],
            'tutup' => ['nullable', 'boolean'],
        ]);

        $kunci = ['tanggal' => $data['tanggal'], 'layanan' => $data['layanan'],
            'jam' => $data['layanan'] === 'grooming' ? $data['jam'] : null,
            'jenis_hewan' => $data['layanan'] === 'pet_hotel' ? $data['jenis_hewan'] : null];

        $set = ScheduleSetting::aktif();
        $bawaan = $data['layanan'] === 'grooming' ? $set->kuota_grooming_per_jam : $set->kapasitas($data['jenis_hewan']);
        $tutup = (bool) ($data['tutup'] ?? false);

        if (! $tutup && (int) $data['kuota'] === $bawaan) {
            ScheduleClosure::where($kunci)->delete(); // kembali ke default
        } else {
            ScheduleClosure::updateOrCreate($kunci, ['kuota' => $data['kuota'], 'tutup' => $tutup, 'alasan' => $tutup ? 'Ditutup admin' : null]);
        }

        return back()->with('sukses', 'Slot diperbarui.');
    }
}
