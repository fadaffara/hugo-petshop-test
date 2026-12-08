<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HealthReport;
use App\Models\Reservation;
use App\Support\GambarUpload;
use App\Support\KartuLaporan;
use App\Support\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Health Report: antrean "Perlu diisi" vs "Terkirim", form report, pratinjau card & PDF. */
class RaporController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q'));
        $base = Reservation::with(['service', 'healthReport', 'pet'])
            ->when($cari !== '', fn ($q) => $q->where(fn ($s) => $s->where('nama_hewan', 'like', "%{$cari}%")->orWhere('nama_pemilik', 'like', "%{$cari}%")));

        $perlu = (clone $base)->where('status', Reservation::DISETUJUI)->whereDate('tanggal', '<=', today()->addDay())
            ->where(fn ($q) => $q->doesntHave('healthReport')->orWhereHas('healthReport', fn ($h) => $h->where('status', 'draft')))
            ->orderBy('tanggal')->orderBy('jam')->get();

        $terkirim = (clone $base)->whereHas('healthReport', fn ($h) => $h->where('status', 'sent'))
            ->latest('selesai_at')->take(30)->get();

        $pilih = $request->filled('r')
            ? Reservation::with(['service', 'healthReport', 'pet'])->find((int) $request->query('r'))
            : $perlu->first();

        return view('admin.rapor', [
            'perlu' => $perlu,
            'terkirim' => $terkirim,
            'r' => $pilih,
            'checklist' => $pilih ? $this->checklist($pilih) : [],
            'cari' => $cari,
        ]);
    }

    /** Item checklist: grooming = isi paket; pet hotel = checklist wajib + fasilitas paket. */
    private function checklist(Reservation $r): array
    {
        $item = $r->isPetHotel()
            ? array_merge(config('hugo.checklist_pet_hotel'), [])
            : ($r->service?->daftarIsi() ?: ['Mandi', 'Potong kuku', 'Bersihkan telinga', 'Sisir bulu']);

        $hasil = collect((array) $r->healthReport?->checklist_hasil)->pluck('ok', 'item');

        return collect($item)->unique()->map(fn ($i) => ['item' => $i, 'ok' => (bool) ($hasil[$i] ?? false)])->values()->all();
    }

    public function simpan(Request $request, Reservation $reservation): RedirectResponse
    {
        abort_if(in_array($reservation->status, [Reservation::DIBATALKAN, Reservation::MENUNGGU_PEMBAYARAN, Reservation::MENUNGGU_VERIFIKASI], true), 422, 'Reservasi belum disetujui.');

        $laporan = $reservation->healthReport ?? new HealthReport(['reservation_id' => $reservation->id]);
        $kirim = $request->input('aksi') === 'kirim';
        $fotoLama = (array) $laporan->foto_paths;
        $pertahankan = array_values(array_intersect($fotoLama, (array) $request->input('foto_lama', [])));

        if (is_string($request->input('berat_saat_datang'))) {
            $request->merge(['berat_saat_datang' => str_replace(',', '.', $request->input('berat_saat_datang'))]);
        }

        $v = Validator::make($request->all(), [
            'nama_groomer' => [$kirim ? 'required' : 'nullable', 'string', 'max:100'],
            'berat_saat_datang' => ['nullable', 'numeric', 'min:0.1', 'max:120'],
            'kondisi_umum' => ['nullable', 'string', 'max:100'],
            'checklist' => ['nullable', 'array'],
            'checklist.*' => ['string', 'max:150'],
            'catatan_groomer' => [$kirim ? 'required' : 'nullable', 'string', 'max:1500'],
            'foto' => ['nullable', 'array', 'max:4'],
            'foto.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'konfirmasi_lunas' => ['nullable', 'boolean'],
        ], [
            'nama_groomer.required' => 'Nama groomer/penjaga wajib diisi sebelum kirim.',
            'catatan_groomer.required' => 'Catatan wajib diisi sebelum kirim.',
            'foto.max' => 'Maksimal 4 foto.',
            'foto.*.image' => 'File harus berupa gambar.',
            'foto.*.max' => 'Ukuran foto maksimal 4 MB.',
        ]);

        $jumlahFoto = count($pertahankan) + count((array) $request->file('foto', []));
        $v->after(function ($v) use ($kirim, $jumlahFoto) {
            if ($jumlahFoto > 4) {
                $v->errors()->add('foto', 'Maksimal 4 foto.');
            }
            if ($kirim && $jumlahFoto < 1) {
                $v->errors()->add('foto', 'Upload minimal 1 foto (foto pertama jadi sampul kartu).');
            }
        });
        $data = $v->validate();

        $baru = [];
        foreach ((array) $request->file('foto', []) as $i => $file) {
            $baru[] = GambarUpload::simpan($file, 'health-report', $reservation->nama_hewan . '-' . $i, 1400);
        }
        foreach (array_diff($fotoLama, $pertahankan) as $hapus) {
            GambarUpload::hapus($hapus);
        }

        $dicentang = (array) ($data['checklist'] ?? []);
        $laporan->fill([
            'nama_groomer' => $data['nama_groomer'] ?? null,
            'berat_saat_datang' => $data['berat_saat_datang'] ?? $reservation->berat_kg,
            'kondisi_umum' => $data['kondisi_umum'] ?? null,
            'checklist_hasil' => collect($this->checklist($reservation))->map(fn ($c) => ['item' => $c['item'], 'ok' => in_array($c['item'], $dicentang, true)])->all(),
            'catatan_groomer' => $data['catatan_groomer'] ?? null,
            'foto_paths' => array_values(array_merge($pertahankan, $baru)),
        ]);

        if ($request->boolean('konfirmasi_lunas') && ! $reservation->is_lunas) {
            $reservation->update(['is_lunas' => true, 'lunas_at' => now()]);
        }

        if ($kirim) {
            $laporan->status = 'sent';
            $laporan->sent_at = now();
            $laporan->save();
            $reservation->update(['status' => Reservation::SELESAI, 'selesai_at' => $reservation->selesai_at ?? now()]);
            Notifikasi::reportTerkirim($reservation);

            return redirect()->route('admin.rapor.index')->with('sukses', 'Health Report ' . $reservation->nama_hewan . ' terkirim. Reservasi ditandai selesai.');
        }

        $laporan->status = $laporan->status === 'sent' ? 'sent' : 'draft';
        $laporan->save();

        return redirect()->route('admin.rapor.index', ['r' => $reservation->id, 'pratinjau' => $request->input('aksi') === 'pratinjau' ? 1 : null])
            ->with('sukses', 'Draf disimpan.');
    }

    public function pdf(Reservation $reservation): Response
    {
        $laporan = $reservation->healthReport;
        abort_unless($laporan, 404);

        return KartuLaporan::pdf($reservation, $laporan);
    }
}
