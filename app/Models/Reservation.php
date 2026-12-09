<?php

namespace App\Models;

use App\Support\Format;
use App\Support\GambarUpload;
use App\Support\Toko;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservation extends Model
{
    public const MENUNGGU_PEMBAYARAN = 'menunggu_pembayaran';
    public const MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';
    public const DISETUJUI = 'disetujui';
    public const SELESAI = 'selesai';
    public const DIBATALKAN = 'dibatalkan';

    public const LABEL_STATUS = [
        self::MENUNGGU_PEMBAYARAN => 'Menunggu Pembayaran',
        self::MENUNGGU_VERIFIKASI => 'Menunggu Verifikasi',
        self::DISETUJUI => 'Disetujui',
        self::SELESAI => 'Selesai',
        self::DIBATALKAN => 'Dibatalkan',
    ];

    public const LABEL_SUMBER = [
        'online' => 'Online',
        'datang_langsung' => 'Datang Langsung',
        'telepon' => 'Telepon',
    ];

    public const LABEL_METODE = [
        'qris' => 'QRIS',
        'transfer_bank' => 'Transfer bank',
        'tunai' => 'Tunai di tempat',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tanggal_checkout' => 'date',
            'berat_kg' => 'float',
            'jumlah_hari' => 'integer',
            'harga_satuan' => 'integer',
            'total_biaya' => 'integer',
            'dp_persen' => 'integer',
            'nominal_dp' => 'integer',
            'sisa_bayar' => 'integer',
            'is_lunas' => 'boolean',
            'kondisi_sehat' => 'boolean',
            'vaksin_valid' => 'boolean',
            'ada_kutu' => 'boolean',
            'galak_agresif' => 'boolean',
            'perlu_pertimbangan' => 'boolean',
            'bukti_uploaded_at' => 'datetime',
            'batas_bayar_at' => 'datetime',
            'dp_dibayar_at' => 'datetime',
            'lunas_at' => 'datetime',
            'ditolak_at' => 'datetime',
            'disetujui_at' => 'datetime',
            'selesai_at' => 'datetime',
            'dibatalkan_at' => 'datetime',
        ];
    }

    /* ------------------------------------------------------------ Relasi */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function healthReport(): HasOne
    {
        return $this->hasOne(HealthReport::class);
    }

    /* ------------------------------------------------------------ Scope */

    /** Reservasi yang memegang slot/kandang. Menunggu pembayaran lewat batas tidak dihitung. */
    public function scopeMenahanKuota(Builder $q): Builder
    {
        return $q->where(function (Builder $q) {
            $q->whereIn('status', [self::MENUNGGU_VERIFIKASI, self::DISETUJUI, self::SELESAI])
                ->orWhere(function (Builder $p) {
                    $p->where('status', self::MENUNGGU_PEMBAYARAN);
                    if (Toko::batalOtomatis()) {
                        $p->where(fn ($b) => $b->whereNull('batas_bayar_at')->orWhere('batas_bayar_at', '>', now()));
                    }
                });
        });
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->whereIn('status', [self::MENUNGGU_PEMBAYARAN, self::MENUNGGU_VERIFIKASI, self::DISETUJUI]);
    }

    public function scopeKategori(Builder $q, string $kategori): Builder
    {
        return $q->whereHas('service', fn ($s) => $s->where('kategori', $kategori));
    }

    /** Membatalkan otomatis reservasi tanpa pembayaran yang melewati batas bayar. */
    public static function batalkanKedaluwarsa(): int
    {
        if (! Toko::batalOtomatis()) {
            return 0;
        }

        $kedaluwarsa = static::query()->where('status', self::MENUNGGU_PEMBAYARAN)
            ->whereNotNull('batas_bayar_at')->where('batas_bayar_at', '<=', now())->get();

        foreach ($kedaluwarsa as $r) {
            $r->update([
                'status' => self::DIBATALKAN,
                'dibatalkan_at' => now(),
                'dibatalkan_oleh' => 'sistem',
                'alasan_batal' => 'Batas bayar habis, pembayaran belum masuk.',
            ]);
            \App\Support\Notifikasi::reservasiDibatalkan($r);
        }

        return $kedaluwarsa->count();
    }

    /* ------------------------------------------------------------ Helper */

    public function nomor(): string
    {
        return '#' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function isGrooming(): bool
    {
        return $this->service?->isGrooming() ?? false;
    }

    public function isPetHotel(): bool
    {
        return $this->service?->isPetHotel() ?? false;
    }

    public function isManual(): bool
    {
        return $this->sumber !== 'online';
    }

    public function labelSumber(): string
    {
        return self::LABEL_SUMBER[$this->sumber] ?? $this->sumber;
    }

    public function labelStatus(): string
    {
        return self::LABEL_STATUS[$this->status] ?? $this->status;
    }

    public function labelLayanan(): string
    {
        return ($this->isPetHotel() ? 'Pet Hotel' : 'Grooming') . ' · ' . $this->labelPaket();
    }

    public function labelPaket(): string
    {
        if ($this->isPetHotel()) {
            return ['small' => 'Anjing Small', 'medium' => 'Anjing Medium', 'large' => 'Anjing Large', 'kucing' => 'Kucing'][$this->ukuran] ?? 'Pet Hotel';
        }

        return $this->service?->nama_paket ?? '-';
    }

    public function labelHewan(): string
    {
        return implode(' · ', array_filter([$this->nama_hewan, ucfirst($this->jenis_hewan), $this->ras]));
    }

    public function profilHewan(): string
    {
        return implode(' · ', array_filter([
            $this->nama_hewan, ucfirst($this->jenis_hewan), $this->ras,
            $this->jenis_kelamin ? ucfirst($this->jenis_kelamin) : null, $this->umur,
            '± ' . rtrim(rtrim(number_format((float) $this->berat_kg, 1, ',', ''), '0'), ',') . ' kg',
        ]));
    }

    public function jamTeks(): ?string
    {
        return $this->jam ? str_replace(':', '.', substr($this->jam, 0, 5)) : null;
    }

    public function jamCheckoutTeks(): string
    {
        return str_replace(':', '.', substr($this->jam_checkout ?: '12:00', 0, 5));
    }

    /** "Kam, 10 Des 2026 · 11.00" atau "12–14 Des 2026 · 2 hari" */
    public function jadwalSingkat(): string
    {
        if ($this->isPetHotel()) {
            $a = $this->tanggal;
            $b = $this->tanggal_checkout;
            $awal = $a->month === $b->month ? $a->format('j') : $a->locale('id')->translatedFormat('j M');

            return $awal . '–' . $b->locale('id')->translatedFormat('j M Y') . ' · ' . $this->jumlah_hari . ' hari';
        }

        return $this->tanggal->locale('id')->translatedFormat('D, j M Y') . ' · ' . $this->jamTeks();
    }

    public function jadwalLengkap(): string
    {
        if ($this->isPetHotel()) {
            return 'Check-in ' . $this->tanggal->locale('id')->translatedFormat('j M') . ' → check-out '
                . $this->tanggal_checkout->locale('id')->translatedFormat('j M') . ', ' . $this->jamCheckoutTeks();
        }

        return Format::tanggal($this->tanggal) . ' · ' . $this->jamTeks();
    }

    public function buktiUrl(): ?string
    {
        return GambarUpload::url($this->bukti_path);
    }

    public function sisaDetikBayar(): int
    {
        return $this->batas_bayar_at ? max(0, $this->batas_bayar_at->getTimestamp() - now()->getTimestamp()) : 0;
    }

    /** Persen DP bila pelanggan memilih opsi DP: nilai tersimpan, atau DP efektif paket bila sebelumnya memilih lunas. */
    public function persenDpOpsi(): int
    {
        return $this->opsi_bayar === 'dp' ? (int) $this->dp_persen : (int) ($this->service?->dpPersenEfektif() ?? 0);
    }

    /** Pelanggan boleh beralih DP ↔ Lunas 100% selama masih menunggu pembayaran dan paketnya memakai DP. */
    public function bisaUbahOpsiBayar(): bool
    {
        return $this->status === self::MENUNGGU_PEMBAYARAN && $this->persenDpOpsi() > 0 && $this->persenDpOpsi() < 100;
    }

    public function bisaUploadBukti(): bool
    {
        return in_array($this->status, [self::MENUNGGU_PEMBAYARAN, self::MENUNGGU_VERIFIKASI], true) && $this->nominal_dp > 0;
    }

    public function buktiDitolak(): bool
    {
        return $this->status === self::MENUNGGU_PEMBAYARAN && $this->ditolak_at !== null;
    }

    public function dibayarSekarangLabel(): string
    {
        return $this->opsi_bayar === 'lunas' ? 'Lunas 100%' : 'DP ' . $this->dp_persen . '%';
    }

    public function skriningBermasalah(): bool
    {
        return ! $this->kondisi_sehat || ! $this->vaksin_valid || $this->ada_kutu || $this->galak_agresif;
    }

    /** Peringatan untuk Admin: [label, warna 'merah'|'kuning']. */
    public function peringatan(): array
    {
        $p = [];
        if ($this->perlu_pertimbangan) {
            $p[] = ['Perlu Pertimbangan Toko', 'kuning'];
        }
        if (! $this->kondisi_sehat) {
            $p[] = ['Tidak sehat', 'merah'];
        }
        if ($this->ada_kutu) {
            $p[] = ['Ada kutu/caplak', 'merah'];
        }
        if ($this->galak_agresif) {
            $p[] = ['Galak/agresif', 'merah'];
        }
        if (! $this->vaksin_valid && ! $this->perlu_pertimbangan) {
            $p[] = ['Vaksin > 1 tahun', 'kuning'];
        }

        return $p;
    }

    public function namaPendekPemilik(): string
    {
        return 'Kak ' . mb_strtoupper(mb_substr(trim($this->nama_pemilik), 0, 1)) . '.';
    }

    /** Langkah status untuk stepper pelanggan & riwayat admin. @return array<int,array{judul:string,ket:?string,state:string}> */
    public function perjalananStatus(): array
    {
        $fmt = fn (?Carbon $t, string $f = 'j M Y, H.i') => $t?->locale('id')->translatedFormat($f);
        $metode = self::LABEL_METODE[$this->metode_bayar] ?? null;
        $langkah = [['judul' => $this->isManual() ? 'Reservasi dibuat admin (' . mb_strtolower($this->labelSumber()) . ')' : 'Reservasi dibuat', 'ket' => $fmt($this->created_at), 'state' => 'done']];

        if ($this->status === self::DIBATALKAN) {
            if ($this->bukti_uploaded_at || $this->dp_dibayar_at) {
                $langkah[] = ['judul' => 'DP dibayar', 'ket' => trim(($metode ? $metode . ' · ' : '') . $fmt($this->bukti_uploaded_at ?? $this->dp_dibayar_at, 'j M, H.i')), 'state' => 'done'];
            }
            $langkah[] = ['judul' => $this->dibatalkan_oleh === 'sistem' ? 'Dibatalkan otomatis' : 'Dibatalkan ' . ($this->dibatalkan_oleh === 'pelanggan' ? 'pelanggan' : 'admin'), 'ket' => trim($fmt($this->dibatalkan_at, 'j M, H.i') . ($this->alasan_batal ? ' · ' . str($this->alasan_batal)->limit(40) : '')), 'state' => 'danger'];

            return $langkah;
        }

        $dibayar = $this->bukti_uploaded_at || $this->dp_dibayar_at || in_array($this->status, [self::DISETUJUI, self::SELESAI], true);

        if ($this->nominal_dp > 0) {
            if ($this->buktiDitolak()) {
                $langkah[] = ['judul' => 'DP dibayar', 'ket' => trim(($metode ? $metode . ' · ' : '') . $fmt($this->bukti_uploaded_at, 'j M, H.i')), 'state' => 'done'];
                $langkah[] = ['judul' => 'Bukti ditolak admin', 'ket' => $fmt($this->ditolak_at, 'j M, H.i') . ' · ' . str($this->alasan_tolak_bukti)->lower(), 'state' => 'danger'];
                $langkah[] = ['judul' => 'Upload ulang bukti', 'ket' => 'Batas ' . $fmt($this->batas_bayar_at, 'j M, H.i'), 'state' => 'current'];
            } elseif ($this->status === self::MENUNGGU_PEMBAYARAN) {
                $langkah[] = ['judul' => 'Menunggu pembayaran DP', 'ket' => 'Batas ' . $fmt($this->batas_bayar_at, 'j M, H.i'), 'state' => 'current'];
                $langkah[] = ['judul' => 'Menunggu verifikasi admin', 'ket' => null, 'state' => 'todo'];
            } else {
                $langkah[] = ['judul' => 'DP dibayar', 'ket' => trim(($metode ? $metode . ' · ' : '') . ($fmt($this->bukti_uploaded_at ?? $this->dp_dibayar_at, 'j M, H.i') ?? '')), 'state' => $dibayar ? 'done' : 'todo'];
                if ($this->status === self::MENUNGGU_VERIFIKASI) {
                    $langkah[] = ['judul' => 'Menunggu verifikasi admin', 'ket' => 'Bukti sedang dicek admin', 'state' => 'current'];
                }
            }
        }

        $langkah[] = in_array($this->status, [self::DISETUJUI, self::SELESAI], true)
            ? ['judul' => 'Disetujui admin', 'ket' => $fmt($this->disetujui_at, 'j M, H.i'), 'state' => $this->status === self::DISETUJUI ? 'current' : 'done']
            : ['judul' => 'Disetujui · ' . ($this->isPetHotel() ? 'kandang' : 'slot') . ' terkunci', 'ket' => null, 'state' => 'todo'];

        $laporan = $this->healthReport?->isSent();
        $langkah[] = $this->status === self::SELESAI
            ? ['judul' => 'Selesai', 'ket' => $fmt($this->selesai_at, 'j M') . ($laporan ? ' · Health Report dikirim' : ''), 'state' => 'current-done']
            : ['judul' => 'Selesai', 'ket' => null, 'state' => 'todo'];

        return $langkah;
    }
}
