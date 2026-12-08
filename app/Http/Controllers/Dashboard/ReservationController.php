<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Dashboard\Concerns\MilikPelanggan;
use App\Http\Requests\Dashboard\StoreReservationRequest;
use App\Http\Requests\Dashboard\UploadBuktiRequest;
use App\Models\Pet;
use App\Models\Reservation;
use App\Models\Service;
use App\Services\ReservationService;
use App\Support\GambarUpload;
use App\Support\Tarif;
use App\Support\Toko;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/**
 * Buat Reservasi (form bertahap) dan Pembayaran (halaman QRIS + unggah bukti transfer DP).
 * Tidak ada lagi perpindahan ke WhatsApp: setelah reservasi dibuat, pelanggan langsung dibawa ke halaman pembayaran.
 */
class ReservationController extends Controller
{
    use MilikPelanggan;

    public function __construct(private readonly ReservationService $layanan)
    {
    }

    /* ======================================================== Form reservasi */

    public function create(Request $request): View
    {
        $pets = $request->user()->pets()->orderBy('nama_hewan')->orderBy('id')->get();
        $services = Service::aktif()->orderBy('kategori')->orderBy('harga')->get();

        // pet_id dan service_id dari tautan (Pesan Lagi 1-Klik, tombol "Pilih paket") hanya dipakai bila valid
        $petId = $pets->contains('id', $request->integer('pet_id')) ? $request->integer('pet_id') : null;
        $serviceId = $services->contains('id', $request->integer('service_id')) ? $request->integer('service_id') : null;

        return view('dashboard.reservasi.create', [
            'jumlahAnabul' => $pets->count(),
            'urlTambahAnabul' => route('dashboard.pets.create', array_filter(['kembali' => 'reservasi', 'service_id' => $serviceId])),
            'cfg' => [
                'pets' => $pets->map(fn (Pet $p) => [
                    'id' => $p->id,
                    'nama' => $p->nama_hewan,
                    'jenis' => $p->jenis_hewan,
                    'jenis_label' => $p->jenis_label,
                    'ras' => $p->ras,
                    'umur' => $p->umur,
                    'berat_kg' => $p->berat_kg,
                    'berat_label' => $p->berat_label,
                    'ukuran' => $p->ukuran(),
                    'ukuran_label' => $p->ukuran_label,
                    'vaksin' => $p->vaksin_label,
                    'vaksin_kode' => $p->status_vaksin,
                    'kebiasaan' => $p->catatan_kebiasaan,
                    'bisa_hotel' => $p->bisaPetHotel(),
                ])->values(),
                'services' => $services
                    ->map(fn (Service $s) => $s->only(['id', 'kategori', 'nama_paket', 'deskripsi', 'jenis_hewan', 'harga', 'harga_kecil', 'harga_sedang', 'harga_besar', 'durasi_menit'])
                        + ['fasilitas' => $s->daftarFasilitas()])
                    ->values(),
                'tags' => config('hugo.tag_keluhan'),
                'syarat' => config('hugo.syarat_penitipan'),
                'ukuranLabel' => Tarif::LABEL,
                // Path RELATIF (tanpa host): tetap benar walaupun APP_URL berbeda host/port dengan alamat
                // yang dibuka di browser (mis. APP_URL=http://localhost tetapi situs dibuka lewat hugo.test).
                'urls' => [
                    'slot' => route('dashboard.reservasi.slot', [], false),
                    'kandang' => route('dashboard.reservasi.kandang', [], false),
                    'store' => route('dashboard.reservasi.store', [], false),
                ],
                'today' => today()->toDateString(),
                'maxDate' => today()->addDays((int) config('hugo.booking.maks_hari_ke_depan'))->toDateString(),
                'maxMalam' => (int) config('hugo.booking.maks_malam'),
                'dpPersen' => Reservation::dpPersen(),
                'dpBatasJam' => Reservation::dpBatasJam(),
                'prefill' => ['pet_id' => $petId, 'service_id' => $serviceId],
            ],
        ]);
    }

    public function store(StoreReservationRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->validated();

        $pet = $request->user()->pets()->findOrFail($data['pet_id']);
        $service = Service::aktif()->findOrFail($data['service_id']);

        $reservasi = $this->layanan->buatUntukPelanggan(
            $request->user(),
            $pet,
            $service,
            Arr::except($data, ['pet_id', 'service_id']),
        );

        $tujuan = route('dashboard.reservasi.show', $reservasi, false);
        $pesan = 'Reservasi dibuat. Bayar DP lewat QRIS dan unggah bukti transfer dalam ' . Reservation::dpBatasJam() . ' jam.';

        if ($request->expectsJson()) {
            session()->flash('sukses', $pesan); // tampil setelah halaman pembayaran dimuat
            return response()->json(['ok' => true, 'kode' => $reservasi->kode_booking, 'redirect' => $tujuan]);
        }

        return redirect($tujuan)->with('sukses', $pesan);
    }

    /* ======================================================== Pembayaran */

    public function show(Reservation $reservation): View
    {
        $this->pastikanMilikku($reservation);

        Reservation::batalkanKedaluwarsa(); // pesanan yang hangus langsung tampil sebagai dibatalkan
        $reservation->refresh()->load(['service', 'pet']);

        return view('dashboard.reservasi.show', [
            'r' => $reservation,
            'qris' => Toko::qrisUrl(),
            'rekening' => Toko::rekening(),
        ]);
    }

    /**
     * Unggah (atau ganti) bukti transfer DP. Hanya untuk reservasi pending_dp:
     * belum lewat batas 1 jam, atau sudah punya bukti (boleh diganti selama admin belum memverifikasi).
     */
    public function bukti(UploadBuktiRequest $request, Reservation $reservation): RedirectResponse
    {
        $this->pastikanMilikku($reservation);

        Reservation::batalkanKedaluwarsa(); // yang hangus jadi cancelled lebih dulu, supaya pesan di bawah tepat

        $fileBaru = null;
        $fileLama = null;

        try {
            DB::transaction(function () use ($request, $reservation, &$fileBaru, &$fileLama) {
                // Kunci baris: unggahan tidak bisa berbalapan dengan scheduler yang membatalkan pesanan hangus.
                $r = Reservation::query()->whereKey($reservation->getKey())->lockForUpdate()->firstOrFail();

                if ($r->status === Reservation::STATUS_CANCELLED) {
                    throw ValidationException::withMessages([
                        'bukti' => 'Reservasi ini sudah dibatalkan karena melewati batas waktu pembayaran. Silakan buat reservasi baru.',
                    ]);
                }

                if ($r->status !== Reservation::STATUS_PENDING_DP) {
                    throw ValidationException::withMessages([
                        'bukti' => 'DP reservasi ini sudah dikonfirmasi, jadi bukti transfer tidak perlu diunggah lagi.',
                    ]);
                }

                if ($r->isDpKedaluwarsa()) {
                    throw ValidationException::withMessages([
                        'bukti' => 'Batas waktu pembayaran sudah lewat. Silakan buat reservasi baru.',
                    ]);
                }

                $fileLama = $r->bukti_dp_path;
                // Foto struk perlu tetap terbaca: sisi terpanjang dibatasi 2000 px (default helper 1200 px)
                $fileBaru = GambarUpload::simpan($request->file('bukti'), 'bukti-dp', $r->kode_booking, 2000);

                $r->update([
                    'bukti_dp_path' => $fileBaru,
                    'bukti_dp_uploaded_at' => now(),
                ]);
            });
        } catch (Throwable $e) {
            GambarUpload::hapus($fileBaru); // transaksi gagal: jangan tinggalkan file yatim
            throw $e;
        }

        GambarUpload::hapus($fileLama);

        return redirect()->route('dashboard.reservasi.show', $reservation)->with(
            'sukses',
            $fileLama
                ? 'Bukti transfer diganti. Admin akan memeriksanya.'
                : 'Bukti transfer terkirim. Admin akan memeriksanya, lalu reservasi Anda dikonfirmasi.'
        );
    }
}
