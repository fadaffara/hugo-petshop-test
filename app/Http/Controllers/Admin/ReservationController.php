<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RescheduleRequest;
use App\Models\Reservation;
use App\Models\ScheduleSetting;
use App\Services\ReservationService;
use App\Support\Format;
use App\Support\ReportCard;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReservationController extends Controller
{
    private const STATUS = ['pending_dp', 'confirmed', 'in_progress', 'completed', 'cancelled'];

    public function __construct(private readonly ReservationService $layanan)
    {
    }

    /* ======================================================== Daftar reservasi */

    /** Tab status (mockup): pending_dp dipecah menurut ada/tidaknya bukti DP; Disetujui = confirmed + in_progress. */
    private const TAB = [
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'disetujui' => 'Disetujui',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    public function index(Request $request): View
    {
        Reservation::batalkanKedaluwarsa(); // DP kedaluwarsa langsung hilang dari antrean aktif

        // Filter yang tidak valid diabaikan (bukan error), karena ini halaman GET biasa.
        $f = Validator::make($request->query(), [
            'status' => ['nullable', Rule::in(array_keys(self::TAB))],
            'q' => ['nullable', 'string', 'max:60'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'detail' => ['nullable', 'integer'],
        ])->valid();

        $status = $f['status'] ?? null;
        $q = $f['q'] ?? null;
        $tanggal = $f['tanggal'] ?? null;

        // Filter dasar (pencarian + tanggal). Pet Hotel ikut bila menginap pada tanggal itu (check-in s/d check-out).
        $dasar = Reservation::query()
            ->when($q, function (Builder $w) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $w->where(fn (Builder $x) => $x->where('kode_booking', 'like', $like)
                    ->orWhere('nama_pemilik', 'like', $like)
                    ->orWhere('nama_hewan', 'like', $like)
                    ->orWhere('no_wa', 'like', $like));
            })
            ->when($tanggal, fn (Builder $w) => $w->whereDate('tanggal_mulai', '<=', $tanggal)
                ->whereRaw('COALESCE(tanggal_selesai, tanggal_mulai) >= ?', [$tanggal]));

        // Jumlah per tab (ikut pencarian dan tanggal)
        $hitung = [];
        foreach (array_keys(self::TAB) as $tab) {
            $hitung[$tab] = $this->filterTab(clone $dasar, $tab)->count();
        }

        $daftar = $this->filterTab((clone $dasar)->with(['service', 'treatmentRecord']), $status);

        if (in_array($status, ['menunggu_pembayaran', 'menunggu_verifikasi', 'disetujui'], true) || $tanggal) {
            $daftar->orderBy('tanggal_mulai')->orderBy('jam_slot')->orderBy('id'); // antrean: yang terdekat dulu
        } elseif (in_array($status, ['selesai', 'dibatalkan'], true)) {
            $daftar->orderByDesc('tanggal_mulai')->orderByDesc('id');
        } else {
            $daftar->orderByDesc('created_at')->orderByDesc('id'); // "Semua": yang terbaru masuk dulu
        }

        // Panel detail (?detail=ID)
        $detail = null;
        if (! empty($f['detail'])) {
            $detail = Reservation::with(['service', 'treatmentRecord', 'user', 'pet'])->find($f['detail']);
        }

        return view('admin.reservasi.index', [
            'reservasi' => $daftar->paginate(15)->withQueryString(),
            'tab' => self::TAB,
            'hitung' => $hitung,
            'totalSemua' => (clone $dasar)->count(),
            'filter' => compact('status', 'q', 'tanggal'),
            'detail' => $detail,
            'alasanCetak' => $detail ? ReportCard::alasan($detail) : null,
        ]);
    }

    private function filterTab(Builder $q, ?string $tab): Builder
    {
        return match ($tab) {
            'menunggu_pembayaran' => $q->where('status', Reservation::STATUS_PENDING_DP)->whereNull('bukti_dp_path'),
            'menunggu_verifikasi' => $q->where('status', Reservation::STATUS_PENDING_DP)->whereNotNull('bukti_dp_path'),
            'disetujui' => $q->whereIn('status', [Reservation::STATUS_CONFIRMED, Reservation::STATUS_IN_PROGRESS]),
            'selesai' => $q->where('status', Reservation::STATUS_COMPLETED),
            'dibatalkan' => $q->where('status', Reservation::STATUS_CANCELLED),
            default => $q,
        };
    }

    /** Alamat lama halaman detail: dibuka sebagai panel detail di daftar reservasi. */
    public function show(Reservation $reservasi): RedirectResponse
    {
        return redirect()->route('admin.reservasi.index', ['detail' => $reservasi->id]);
    }

    /* ======================================================== Aksi status */

    public function konfirmasiDp(Reservation $reservasi): RedirectResponse
    {
        if ($reservasi->konfirmasiDp()) {
            return back()->with('sukses', "DP {$reservasi->kode_booking} dikonfirmasi. Jadwal atau kandang sekarang terkunci.");
        }

        $pesan = $reservasi->fresh()->status === Reservation::STATUS_CANCELLED
            ? 'Batas transfer DP sudah lewat, reservasi dibatalkan otomatis dan kuotanya dilepas. Minta pelanggan membuat reservasi baru.'
            : 'Hanya reservasi berstatus Pending DP yang bisa dikonfirmasi.';

        return back()->with('galat', $pesan);
    }

    public function mulai(Reservation $reservasi): RedirectResponse
    {
        if (! $reservasi->mulaiPerawatan()) {
            return back()->with('galat', 'Layanan hanya bisa dimulai dari status Terkonfirmasi.');
        }

        return redirect()->route('admin.rapor.index', ['r' => $reservasi->id])
            ->with('sukses', "Layanan {$reservasi->kode_booking} dimulai. Isi pengamatan awal {$reservasi->nama_hewan} di rapor perawatan.");
    }

    public function batalkan(Reservation $reservasi): RedirectResponse
    {
        if (! $reservasi->batalkan()) {
            return back()->with('galat', 'Hanya reservasi Pending DP atau Terkonfirmasi yang bisa dibatalkan.');
        }

        return back()->with('sukses', "Reservasi {$reservasi->kode_booking} dibatalkan dan kuotanya dilepas.");
    }

    public function lunas(Request $request, Reservation $reservasi): RedirectResponse
    {
        $lunas = $request->boolean('is_paid', true);

        if (! in_array($reservasi->status, [Reservation::STATUS_CONFIRMED, Reservation::STATUS_IN_PROGRESS, Reservation::STATUS_COMPLETED], true)) {
            return back()->with('galat', 'Pelunasan hanya bisa dicatat setelah DP dikonfirmasi.');
        }

        $reservasi->update(['is_paid' => $lunas]);

        return back()->with('sukses', $lunas
            ? "Reservasi {$reservasi->kode_booking} ditandai lunas."
            : "Status lunas {$reservasi->kode_booking} dibatalkan.");
    }

    /* ======================================================== Reschedule */

    public function reschedule(RescheduleRequest $request, Reservation $reservasi): JsonResponse|RedirectResponse
    {
        $baru = $this->layanan->jadwalUlang($reservasi, $request->validated());

        $pesan = "Jadwal {$baru->kode_booking} diubah. Kuota lama dilepas dan kuota baru dikunci.";

        if ($request->expectsJson()) {
            session()->flash('sukses', $pesan); // ditampilkan setelah halaman dimuat ulang
            return response()->json(['ok' => true]);
        }

        return back()->with('sukses', $pesan);
    }

    /** Slot grooming pada satu tanggal, dengan reservasi ini dikecualikan dari hitungan. */
    public function slotGrooming(Request $request, Reservation $reservasi): JsonResponse
    {
        abort_unless($reservasi->service->isGrooming(), 404);

        $d = $request->validate(['tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today']]);

        return response()->json([
            'slots' => ScheduleSetting::slotGroomingTersedia($d['tanggal'], $reservasi->id)->all(),
        ]);
    }

    /** Ketersediaan kandang per rentang tanggal, dengan reservasi ini dikecualikan dari hitungan. */
    public function kuotaKandang(Request $request, Reservation $reservasi): JsonResponse
    {
        abort_unless($reservasi->service->isPenitipan(), 404);

        $d = $request->validate([
            'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
        ]);

        $maks = (int) config('hugo.booking.maks_malam');
        if ((int) Carbon::parse($d['check_in'])->diffInDays(Carbon::parse($d['check_out'])) > $maks) {
            return response()->json(['tersedia' => false, 'pesan' => "Maksimal {$maks} malam per reservasi."]);
        }

        $jenis = $reservasi->jenis_hewan;
        $perMalam = ScheduleSetting::kuotaKandangPerMalam($jenis, $d['check_in'], $d['check_out'], $reservasi->id);

        $kapasitas = (int) ($perMalam->first()['kapasitas'] ?? 0);
        $penuh = $perMalam->firstWhere('sisa', 0);

        $pesan = null;
        if ($kapasitas < 1) {
            $pesan = "Kuota kandang {$jenis} belum diatur.";
        } elseif ($penuh) {
            $pesan = "Kandang {$jenis} penuh pada " . Format::tanggal($penuh['tanggal']) . '.';
        }

        return response()->json([
            'malam' => $perMalam->count(),
            'sisa' => (int) $perMalam->min('sisa'),
            'tersedia' => $pesan === null,
            'pesan' => $pesan,
        ]);
    }

    /* ======================================================== PDF */

    public function cetak(Request $request, Reservation $reservasi)
    {
        $reservasi->load(['service', 'treatmentRecord']);

        if ($alasan = ReportCard::alasan($reservasi)) {
            return redirect()->route('admin.rapor.index', ['r' => $reservasi->id])->with('galat', $alasan);
        }

        $pdf = Pdf::loadView('pdf.healthy-report-card', ['d' => ReportCard::data($reservasi)])
            ->setPaper('a4', 'portrait');

        $nama = 'healthy-report-card-' . $reservasi->kode_booking . '.pdf';

        return $request->boolean('unduh') ? $pdf->download($nama) : $pdf->stream($nama);
    }
}
