<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\ScheduleSetting;
use App\Models\Service;
use App\Models\User;
use App\Services\AlurReservasi;
use App\Services\Ketersediaan;
use App\Support\Format;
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
    public function __construct(private AlurReservasi $alur)
    {
    }

    public function index(Request $request): View
    {
        Reservation::batalkanKedaluwarsa();

        $q = trim((string) $request->query('q'));
        $tanggal = $request->query('tanggal');
        $sumber = in_array($request->query('sumber'), ['online', 'manual'], true) ? $request->query('sumber') : null;
        $status = array_key_exists((string) $request->query('status'), Reservation::LABEL_STATUS) ? $request->query('status') : null;

        $daftar = Reservation::with(['service', 'user'])
            ->when($q !== '', function ($w) use ($q) {
                $angka = ltrim(preg_replace('/\D/', '', $q), '0');
                $w->where(function ($s) use ($q, $angka) {
                    $s->where('nama_pemilik', 'like', "%{$q}%")->orWhere('nama_hewan', 'like', "%{$q}%")
                        ->orWhere('no_hp_pemilik', 'like', "%{$q}%");
                    if ($angka !== '') {
                        $s->orWhere('id', (int) $angka);
                    }
                });
            })
            ->when($tanggal && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal), fn ($w) => $w->where(function ($s) use ($tanggal) {
                $s->whereDate('tanggal', $tanggal)->orWhere(fn ($p) => $p->whereDate('tanggal', '<=', $tanggal)->whereDate('tanggal_checkout', '>=', $tanggal));
            }))
            ->when($sumber, fn ($w) => $w->where('sumber', $sumber))
            ->when($status, fn ($w) => $w->where('status', $status))
            ->latest('id')->paginate(10)->withQueryString();

        $detail = $request->filled('detail') ? Reservation::with(['service', 'user', 'healthReport'])->find((int) $request->query('detail')) : null;
        $set = ScheduleSetting::aktif();

        return view('admin.reservasi.index', [
            'daftar' => $daftar,
            'detail' => $detail,
            'filter' => compact('q', 'tanggal', 'sumber', 'status'),
            'paket' => Service::aktif()->orderBy('urutan')->get()->map->untukJs()->values(),
            'rekening' => Toko::rekeningTeks(),
            'checkout' => ScheduleSetting::hm($set->checkout_batas),
        ]);
    }

    public function slotGrooming(Request $request, Ketersediaan $k): JsonResponse
    {
        $data = $request->validate(['tanggal' => ['required', 'date_format:Y-m-d']]);

        return response()->json($k->grooming(Carbon::parse($data['tanggal'])));
    }

    public function kandang(Request $request, Ketersediaan $k): JsonResponse
    {
        $data = $request->validate(['jenis' => ['required', Rule::in(['kucing', 'anjing'])], 'dari' => ['required', 'date_format:Y-m-d'], 'hari' => ['nullable', 'integer', 'min:1', 'max:62']]);

        return response()->json(['malam' => array_values($k->petHotel(Carbon::parse($data['dari']), (int) ($data['hari'] ?? 7), $data['jenis']))]);
    }

    /** Reservasi manual (datang langsung / telepon). */
    public function store(Request $request): RedirectResponse
    {
        if (is_string($request->input('berat_kg'))) {
            $request->merge(['berat_kg' => str_replace([',', 'kg', ' '], ['.', '', ''], strtolower($request->input('berat_kg')))]);
        }

        $data = $request->validateWithBag('manual', [
            'kanal_manual' => ['required', Rule::in(['datang', 'telepon'])],
            'nama_pemilik' => ['required', 'string', 'max:100'],
            'no_hp_pemilik' => ['required', 'string', 'regex:/^[0-9+\s-]{8,20}$/'],
            'email_pemilik' => ['nullable', 'email', 'max:255'],
            'nama_hewan' => ['required', 'string', 'max:80'],
            'berat_kg' => ['required', 'numeric', 'min:0.1', 'max:120'],
            'jenis_hewan' => ['required', Rule::in(['kucing', 'anjing'])],
            'ras' => ['nullable', 'string', 'max:100'],
            'umur' => ['nullable', 'string', 'max:50'],
            'jenis_kelamin' => ['required', Rule::in(['jantan', 'betina'])],
            'kondisi_sehat' => ['required', 'boolean'],
            'vaksin_valid' => ['required', 'boolean'],
            'ada_kutu' => ['required', 'boolean'],
            'galak_agresif' => ['required', 'boolean'],
            'catatan_pemilik' => ['nullable', 'string', 'max:500'],
            'service_id' => ['required', Rule::exists('services', 'id')],
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'jam' => ['nullable', 'date_format:H:i'],
            'tanggal_checkout' => ['nullable', 'date_format:Y-m-d', 'after:tanggal'],
            'jam_checkout' => ['nullable', 'date_format:H:i'],
            'pembayaran' => ['required', Rule::in(['tunai', 'transfer', 'belum'])],
            'nama_pengirim' => ['nullable', 'string', 'max:100'],
            'bank_pengirim' => ['nullable', 'string', 'max:60'],
            'bukti' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], PesanValidasi::id() + ['no_hp_pemilik.regex' => 'No. HP tidak valid.', 'tanggal_checkout.after' => 'Check-out harus setelah check-in.'], [
            'nama_pemilik' => 'Nama', 'no_hp_pemilik' => 'No. HP', 'nama_hewan' => 'Nama hewan', 'berat_kg' => 'Berat',
            'service_id' => 'Paket', 'tanggal' => 'Tanggal', 'jam' => 'Jam', 'pembayaran' => 'Pembayaran',
        ]);

        $service = Service::findOrFail($data['service_id']);
        if (! $service->cocokUntuk($data['jenis_hewan'])) {
            return back()->withInput()->withErrors(['service_id' => 'Paket ini bukan untuk ' . $data['jenis_hewan'] . '.'], 'manual');
        }
        if ($service->isGrooming() && empty($data['jam'])) {
            return back()->withInput()->withErrors(['jam' => 'Pilih jam grooming.'], 'manual');
        }
        if ($service->isPetHotel() && empty($data['tanggal_checkout'])) {
            return back()->withInput()->withErrors(['tanggal_checkout' => 'Pilih tanggal check-out.'], 'manual');
        }

        $sudahBayar = $data['pembayaran'] !== 'belum';
        $akun = filled($data['email_pemilik'] ?? null)
            ? User::where('email', strtolower($data['email_pemilik']))->where('role', User::ROLE_CUSTOMER)->first() : null;

        $r = $this->alur->buat([...$data,
            'service' => $service,
            'user_id' => $akun?->id,
            'sumber' => 'manual',
            'no_hp_pemilik' => Format::nomorWaTampil($data['no_hp_pemilik']),
            'status_vaksin' => $data['vaksin_valid'] ? 'sudah_vaksin' : 'belum_vaksin',
            'opsi_bayar' => 'dp',
            'metode_bayar' => match ($data['pembayaran']) { 'tunai' => 'tunai', 'transfer' => 'transfer_bank', default => null },
            'status_awal' => $sudahBayar ? Reservation::DISETUJUI : 'auto',
            'disetujui_oleh' => $request->user()->name,
            'bukti' => $data['pembayaran'] === 'transfer' ? $request->file('bukti') : null,
            'nama_pengirim' => $data['pembayaran'] === 'transfer' ? ($data['nama_pengirim'] ?? null) : null,
            'bank_pengirim' => $data['pembayaran'] === 'transfer' ? ($data['bank_pengirim'] ?? null) : null,
        ]);

        return redirect()->route('admin.reservasi.index', ['detail' => $r->id])
            ->with('sukses', 'Reservasi manual ' . $r->nomor() . ' tersimpan' . ($r->status === Reservation::DISETUJUI ? ' dan langsung disetujui.' : '. Menunggu pembayaran.'));
    }

    public function setujui(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->alur->setujui($reservation, $request->user()->name);

        return $this->kembali($reservation, 'DP ' . $reservation->nomor() . ' disetujui. Slot terkunci.');
    }

    /** Modal "Tolak": tolak bukti (minta upload ulang) ATAU batalkan reservasi. */
    public function tolak(Request $request, Reservation $reservation): RedirectResponse
    {
        $data = $request->validate([
            'tindakan' => ['required', Rule::in(['tolak_bukti', 'batalkan'])],
            'alasan' => ['required', 'string', 'max:150'],
            'catatan' => ['required', 'string', 'max:500'],
        ], ['catatan.required' => 'Alasan penolakan wajib diisi.', 'alasan.required' => 'Pilih alasan.']);

        if ($data['tindakan'] === 'tolak_bukti') {
            $this->alur->tolakBukti($reservation, $data['alasan'], $data['catatan']);

            return $this->kembali($reservation, 'Bukti ditolak. Pelanggan diminta upload ulang.');
        }

        $this->alur->batalkan($reservation, 'admin', $data['catatan']);

        return $this->kembali($reservation, 'Reservasi ' . $reservation->nomor() . ' dibatalkan. Slot dibuka lagi.');
    }

    /** Modal "Batalkan reservasi" (DP dikembalikan / hangus). */
    public function batalkan(Request $request, Reservation $reservation): RedirectResponse
    {
        $data = $request->validate([
            'refund' => ['required', Rule::in(['kembali', 'hangus'])],
            'catatan' => ['required', 'string', 'max:500'],
        ], ['catatan.required' => 'Alasan pembatalan wajib diisi.']);

        $this->alur->batalkan($reservation, 'admin', $data['catatan'], $data['refund'] === 'kembali');
        $pesan = $reservation->status_refund === 'perlu_refund_manual' ? ' Ditandai Perlu Refund Manual.' : '';

        return $this->kembali($reservation, 'Reservasi ' . $reservation->nomor() . ' dibatalkan.' . $pesan);
    }

    public function tandaiBayar(Request $request, Reservation $reservation): RedirectResponse
    {
        $data = $request->validate([
            'metode' => ['required', Rule::in(['tunai', 'transfer'])],
            'nama_pengirim' => ['nullable', 'string', 'max:100'],
            'bank_pengirim' => ['nullable', 'string', 'max:60'],
            'bukti' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $this->alur->tandaiBayar($reservation, $request->user()->name, $data['metode'], $data['nama_pengirim'] ?? null, $data['bank_pengirim'] ?? null, $request->file('bukti'));

        return $this->kembali($reservation, 'DP ' . $reservation->nomor() . ' ditandai sudah dibayar. Status: Disetujui.');
    }

    public function lunas(Reservation $reservation): RedirectResponse
    {
        $this->alur->konfirmasiLunas($reservation);

        return $this->kembali($reservation, 'Pelunasan sisa ' . $reservation->nomor() . ' dikonfirmasi.');
    }

    public function refundSelesai(Reservation $reservation): RedirectResponse
    {
        abort_unless($reservation->status_refund === 'perlu_refund_manual', 422);
        $reservation->update(['status_refund' => 'selesai_refund']);

        return $this->kembali($reservation, 'Refund ' . $reservation->nomor() . ' ditandai selesai.');
    }

    private function kembali(Reservation $r, string $pesan): RedirectResponse
    {
        $balik = url()->previous();
        $tujuan = str_contains($balik, '/admin/') ? $balik : route('admin.reservasi.index', ['detail' => $r->id]);

        return redirect()->to($tujuan)->with('sukses', $pesan);
    }
}
