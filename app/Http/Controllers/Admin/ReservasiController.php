<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pet;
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
        $tgl = fn (string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query($k)) ? $request->query($k) : null;
        [$dari, $sampai] = [$tgl('date_from'), $tgl('date_to')];
        if ($dari && $sampai && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }
        $sumber = array_key_exists((string) $request->query('sumber'), Reservation::LABEL_SUMBER) ? $request->query('sumber') : null;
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
            // Rentang dihitung tumpang-tindih: grooming = tanggalnya, Pet Hotel = check-in s/d check-out
            ->when($dari, fn ($w) => $w->whereRaw('COALESCE(tanggal_checkout, tanggal) >= ?', [$dari]))
            ->when($sampai, fn ($w) => $w->whereDate('tanggal', '<=', $sampai))
            ->when($sumber, fn ($w) => $w->where('sumber', $sumber))
            ->when($status, fn ($w) => $w->where('status', $status))
            ->latest('id')->paginate(10)->withQueryString();

        $detail = $request->filled('detail') ? Reservation::with(['service', 'user', 'healthReport'])->find((int) $request->query('detail')) : null;
        $set = ScheduleSetting::aktif();

        return view('admin.reservasi.index', [
            'daftar' => $daftar,
            'detail' => $detail,
            'filter' => ['q' => $q, 'date_from' => $dari, 'date_to' => $sampai, 'sumber' => $sumber, 'status' => $status],
            'pelanggan' => User::where('role', User::ROLE_CUSTOMER)->with('pets')->orderBy('name')->get()->map(fn (User $u) => [
                'id' => $u->id, 'nama' => $u->name, 'hp' => Format::nomorWaTampil($u->no_wa ?? ''), 'email' => $u->email,
                'pets' => $u->pets->map(fn (Pet $p) => $p->only(['id', 'nama_hewan', 'jenis_hewan', 'jenis_kelamin', 'ras', 'umur', 'berat_kg', 'status_vaksin']))->values(),
            ])->values(),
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
            'sumber' => ['required', Rule::in(['datang_langsung', 'telepon'])],
            'tipe_pelanggan' => ['required', Rule::in(['walkin', 'terdaftar'])],
            'user_id' => ['nullable', 'required_if:tipe_pelanggan,terdaftar', Rule::exists('users', 'id')->where('role', User::ROLE_CUSTOMER)],
            'pet_id' => ['nullable', 'integer'],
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
        ], PesanValidasi::id() + ['no_hp_pemilik.regex' => 'No. HP tidak valid.', 'tanggal_checkout.after' => 'Check-out harus setelah check-in.', 'user_id.required_if' => 'Pilih pelanggan terdaftar.', 'user_id.exists' => 'Pelanggan tidak ditemukan.'], [
            'nama_pemilik' => 'Nama', 'no_hp_pemilik' => 'No. HP', 'nama_hewan' => 'Nama hewan', 'berat_kg' => 'Berat',
            'service_id' => 'Paket', 'tanggal' => 'Tanggal', 'jam' => 'Jam', 'pembayaran' => 'Pembayaran',
        ]);

        // Pelanggan terdaftar: reservasi terhubung ke akun (& anabul terdaftar bila dipilih). Walk-in: tanpa akun, tidak membuat user.
        $akun = $data['tipe_pelanggan'] === 'terdaftar' ? User::find($data['user_id']) : null;
        $pet = null;
        if ($akun && filled($data['pet_id'] ?? null)) {
            $pet = $akun->pets()->find($data['pet_id']);
            if (! $pet) {
                return back()->withInput()->withErrors(['pet_id' => 'Anabul tidak terdaftar pada akun pelanggan ini.'], 'manual');
            }
            // Data anabul diambil dari profilnya agar sama dengan yang dilihat pelanggan
            $data = array_merge($data, array_filter($pet->only(['nama_hewan', 'jenis_hewan', 'jenis_kelamin', 'ras', 'umur', 'berat_kg']), fn ($v) => $v !== null));
        }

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

        $r = $this->alur->buat([...$data,
            'service' => $service,
            'user_id' => $akun?->id,
            'pet_id' => $pet?->id,
            'email_pemilik' => ($data['email_pemilik'] ?? null) ?: $akun?->email,
            'no_hp_pemilik' => Format::nomorWaTampil($data['no_hp_pemilik']),
            'status_vaksin' => $pet?->status_vaksin ?? ($data['vaksin_valid'] ? 'sudah_vaksin' : 'belum_vaksin'),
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
