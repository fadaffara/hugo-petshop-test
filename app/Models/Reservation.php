<?php

namespace App\Models;

use App\Support\GambarUpload;
use App\Support\Tarif;
use App\Support\Toko;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Reservation extends Model
{
    use HasFactory;

    public const STATUS_PENDING_DP = 'pending_dp';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Nilai DEFAULT. Nilai yang berlaku dibaca dari halaman Pengaturan lewat dpPersen() dan dpBatasJam()
     * (App\Support\Toko), default 50% dan 1 jam.
     */
    public const DP_PERSEN = 50;
    public const DP_BATAS_JAM = 1;

    public const VAKSIN_LENGKAP = 'lengkap';
    public const VAKSIN_BELUM_LENGKAP = 'belum_lengkap';
    public const VAKSIN_BELUM = 'belum_vaksin';
    public const VAKSIN_TIDAK_TAHU = 'tidak_tahu';

    protected $fillable = [
        'kode_booking',
        'user_id',
        'pet_id',
        'service_id',
        'nama_pemilik',
        'no_wa',
        'nama_hewan',
        'jenis_hewan',
        'ras',
        'umur_berat',
        'berat_kg',
        'ukuran',
        'keluhan_tags',
        'catatan_keluhan',
        'status_vaksin',
        'catatan_groomer',
        'tanggal_mulai',
        'jam_slot',
        'tanggal_selesai',
        'jumlah_malam',
        'harga_satuan',
        'total_biaya',
        'nominal_dp',
        'sisa_tagihan',
        'is_paid',
        'status',
        'dp_expires_at',
        'bukti_dp_path',
        'bukti_dp_uploaded_at',
    ];

    // nominal_dp sengaja tidak punya default: selalu dihitung dari total_biaya (lihat hitungDp dan hook creating).
    protected $attributes = [
        'status' => self::STATUS_PENDING_DP,
        'jumlah_malam' => 1,
        'is_paid' => false,
    ];

    protected function casts(): array
    {
        return [
            'keluhan_tags' => 'array',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'jumlah_malam' => 'integer',
            'berat_kg' => 'float',
            'harga_satuan' => 'integer',
            'total_biaya' => 'integer',
            'nominal_dp' => 'integer',
            'sisa_tagihan' => 'integer',
            'is_paid' => 'boolean',
            'dp_expires_at' => 'datetime',
            'bukti_dp_uploaded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $reservasi) {
            if (empty($reservasi->kode_booking)) {
                $reservasi->kode_booking = static::generateKodeBooking();
            }

            // Batas bayar DP sejak reservasi dibuat (default 1 jam, lihat Pengaturan)
            if ($reservasi->status === self::STATUS_PENDING_DP && empty($reservasi->dp_expires_at)) {
                $reservasi->dp_expires_at = now()->addHours(static::dpBatasJam());
            }

            // Jaring pengaman: kalau pembuat tidak mengisi DP, hitung 50% dari total
            if ($reservasi->nominal_dp === null) {
                $reservasi->nominal_dp = static::hitungDp((int) $reservasi->total_biaya);
            }
        });

        // sisa tagihan selalu konsisten: total biaya - DP
        static::saving(function (self $reservasi) {
            $reservasi->sisa_tagihan = max(0, (int) $reservasi->total_biaya - (int) $reservasi->nominal_dp);
        });
    }

    /**
     * 50% dari total, dibulatkan ke atas. Hanya memakai bilangan bulat (tanpa float) supaya hasilnya
     * persis sama dengan rumus di resources/js/dashboard.js: floor((total * persen + 99) / 100).
     */
    public static function hitungDp(int $total, ?int $persen = null): int
    {
        return intdiv(max(0, $total) * ($persen ?? static::dpPersen()) + 99, 100);
    }

    /** Besaran DP yang berlaku (persen). */
    public static function dpPersen(): int
    {
        return Toko::dpPersen();
    }

    /** Batas waktu bayar DP yang berlaku (jam). */
    public static function dpBatasJam(): int
    {
        return Toko::dpBatasJam();
    }

    /* ---------------------------------------------------------------- Relasi */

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

    public function treatmentRecord(): HasOne
    {
        return $this->hasOne(TreatmentRecord::class);
    }

    /* ---------------------------------------------------------------- Scope */

    /**
     * pending_dp yang masih sah, yaitu salah satu dari:
     *  - batas bayar DP belum lewat, atau
     *  - bukti transfer sudah diunggah (menunggu verifikasi admin, tidak ikut hangus walau lewat 1 jam).
     */
    public function scopePendingAktif(Builder $query): Builder
    {
        // Pembatalan otomatis dimatikan di Pengaturan: semua pending_dp tetap memegang kuota
        if (! Toko::dpBatalOtomatis()) {
            return $query->where('status', self::STATUS_PENDING_DP);
        }

        return $query->where('status', self::STATUS_PENDING_DP)
            ->where(function (Builder $q) {
                $q->where('dp_expires_at', '>', now())
                    ->orWhereNotNull('bukti_dp_path');
            });
    }

    /**
     * Reservasi yang sedang "memegang" kuota:
     *  - confirmed / in_progress / completed, atau
     *  - pending_dp yang masih sah (lihat scopePendingAktif).
     * pending_dp kedaluwarsa tanpa bukti otomatis tidak terhitung, jadi kuota langsung lepas
     * walaupun scheduler belum sempat menjalankan pembatalan.
     */
    public function scopeMenahanKuota(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereIn('status', [
                self::STATUS_CONFIRMED,
                self::STATUS_IN_PROGRESS,
                self::STATUS_COMPLETED,
            ])->orWhere(function (Builder $p) {
                $p->pendingAktif();
            });
        });
    }

    /** Reservasi yang masih berjalan dan belum selesai: dasar kartu "pesanan aktif" di dashboard pelanggan. */
    public function scopeBerjalan(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereIn('status', [self::STATUS_CONFIRMED, self::STATUS_IN_PROGRESS])
                ->orWhere(function (Builder $p) {
                    $p->pendingAktif();
                });
        });
    }

    /** pending_dp yang melewati dp_expires_at DAN belum punya bukti transfer. */
    public function scopeKedaluwarsa(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING_DP)
            ->where('dp_expires_at', '<=', now())
            ->whereNull('bukti_dp_path');
    }

    public function scopeBerstatus(Builder $query, string|array $status): Builder
    {
        return $query->whereIn('status', (array) $status);
    }

    public function scopeGrooming(Builder $query): Builder
    {
        return $query->whereRelation('service', 'kategori', Service::KATEGORI_GROOMING);
    }

    public function scopePenitipan(Builder $query): Builder
    {
        return $query->whereRelation('service', 'kategori', Service::KATEGORI_PENITIPAN);
    }

    /**
     * Penitipan yang menginap pada minimal satu malam di rentang [checkIn, checkOut).
     * Dua rentang bertabrakan bila: mulai < checkOut  DAN  selesai > checkIn.
     */
    public function scopeTumpangTindihPenitipan(Builder $query, CarbonInterface $checkIn, CarbonInterface $checkOut): Builder
    {
        return $query->where('tanggal_mulai', '<', $checkOut->toDateString())
            ->where('tanggal_selesai', '>', $checkIn->toDateString());
    }

    /* ----------------------------------------- Pembatalan otomatis (DP kedaluwarsa) */

    /**
     * Batalkan pending_dp yang lewat dp_expires_at, HANYA bila bukti_dp_path masih kosong.
     * Pelanggan yang sudah mengunggah bukti sebelum 1 jam tidak hangus saat menunggu verifikasi admin.
     * Dipanggil oleh scheduler (reservations:cancel-expired) dan oleh setiap pengecekan ketersediaan.
     *
     * @return int jumlah reservasi yang dibatalkan
     */
    public static function batalkanKedaluwarsa(): int
    {
        // Admin bisa mematikan pembatalan otomatis di Pengaturan > Pembayaran DP
        if (! Toko::dpBatalOtomatis()) {
            return 0;
        }

        return static::kedaluwarsa()->update(['status' => self::STATUS_CANCELLED]);
    }

    public static function generateKodeBooking(): string
    {
        do {
            $kode = 'HGO-' . now()->format('ymd') . '-' . strtoupper(Str::random(4));
        } while (static::where('kode_booking', $kode)->exists());

        return $kode;
    }

    /* ---------------------------------------------------------------- Alur status */

    public function sudahUnggahBukti(): bool
    {
        return filled($this->bukti_dp_path);
    }

    /** Batas bayar DP sudah lewat DAN belum ada bukti transfer. */
    public function isDpKedaluwarsa(): bool
    {
        return Toko::dpBatalOtomatis()
            && $this->status === self::STATUS_PENDING_DP
            && ! $this->sudahUnggahBukti()
            && $this->dp_expires_at !== null
            && $this->dp_expires_at->isPast();
    }

    /** Sisa detik sampai batas bayar DP (0 jika sudah lewat). Dihitung dengan timestamp bulat agar bebas beda versi Carbon. */
    public function sisaDetikDp(): int
    {
        if ($this->dp_expires_at === null) {
            return 0;
        }

        return max(0, $this->dp_expires_at->getTimestamp() - now()->getTimestamp());
    }

    /** Admin memvalidasi DP. Gagal (false) bila status bukan pending_dp atau batas waktu sudah lewat tanpa bukti. */
    public function konfirmasiDp(): bool
    {
        if ($this->status !== self::STATUS_PENDING_DP) {
            return false;
        }

        if ($this->isDpKedaluwarsa()) {
            $this->update(['status' => self::STATUS_CANCELLED]);

            return false;
        }

        return $this->update(['status' => self::STATUS_CONFIRMED]);
    }

    /** Hewan datang dan mulai ditangani. */
    public function mulaiPerawatan(): bool
    {
        return $this->ubahStatus([self::STATUS_CONFIRMED], self::STATUS_IN_PROGRESS);
    }

    public function selesaikan(): bool
    {
        return $this->ubahStatus([self::STATUS_IN_PROGRESS], self::STATUS_COMPLETED);
    }

    public function batalkan(): bool
    {
        return $this->ubahStatus([self::STATUS_PENDING_DP, self::STATUS_CONFIRMED], self::STATUS_CANCELLED);
    }

    public function tandaiLunas(): bool
    {
        return $this->update(['is_paid' => true]);
    }

    private function ubahStatus(array $dari, string $ke): bool
    {
        if (! in_array($this->status, $dari, true)) {
            return false;
        }

        return $this->update(['status' => $ke]);
    }

    /* ---------------------------------------------------------------- Accessor */

    public function isGrooming(): bool
    {
        return $this->service?->isGrooming() ?? false;
    }

    public function isPenitipan(): bool
    {
        return $this->service?->isPenitipan() ?? false;
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn () => match ($this->status) {
            self::STATUS_PENDING_DP => 'Menunggu DP',
            self::STATUS_CONFIRMED => 'Terkonfirmasi',
            self::STATUS_IN_PROGRESS => 'Sedang Dirawat',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => $this->status,
        });
    }

    /** "Anjing · 8 kg · Medium (4–10 kg)" untuk tampilan admin. */
    protected function profilHewan(): Attribute
    {
        return Attribute::get(fn () => implode(' · ', array_filter([
            ucfirst((string) $this->jenis_hewan),
            Tarif::berat($this->berat_kg),
            Tarif::label($this->ukuran),
        ])));
    }

    /** Persen DP reservasi ini (dihitung dari nominal tersimpan, karena besaran DP bisa diubah di Pengaturan). */
    public function persenDp(): int
    {
        return $this->total_biaya > 0
            ? (int) round($this->nominal_dp * 100 / $this->total_biaya)
            : static::dpPersen();
    }

    /** Harga satuan yang dipakai (reservasi lama tanpa snapshot memakai harga paket). */
    public function hargaSatuanBerlaku(): int
    {
        return (int) ($this->harga_satuan ?? $this->service?->harga ?? 0);
    }

    /** Status untuk admin: pending_dp dipecah menurut ada/tidaknya bukti DP. */
    public function statusAdmin(): string
    {
        return match (true) {
            $this->status === self::STATUS_PENDING_DP && $this->sudahUnggahBukti() => 'menunggu_verifikasi',
            $this->status === self::STATUS_PENDING_DP => 'menunggu_pembayaran',
            default => $this->status,
        };
    }

    /** URL gambar bukti transfer DP (null bila belum diunggah). */
    protected function buktiDpUrl(): Attribute
    {
        return Attribute::get(fn () => GambarUpload::url($this->bukti_dp_path));
    }

    /**
     * Tahap pesanan dari sudut pandang pelanggan. Status "pending_dp" dipecah tiga karena yang
     * perlu dilakukan pelanggan berbeda: bayar, menunggu admin, atau sudah hangus.
     *
     * @return 'menunggu_dp'|'menunggu_verifikasi'|'kedaluwarsa'|'terkonfirmasi'|'dirawat'|'selesai'|'dibatalkan'
     */
    public function tahapPelanggan(): string
    {
        return match (true) {
            $this->status === self::STATUS_PENDING_DP && $this->sudahUnggahBukti() => 'menunggu_verifikasi',
            $this->status === self::STATUS_PENDING_DP && $this->isDpKedaluwarsa() => 'kedaluwarsa',
            $this->status === self::STATUS_PENDING_DP => 'menunggu_dp',
            $this->status === self::STATUS_CONFIRMED => 'terkonfirmasi',
            $this->status === self::STATUS_IN_PROGRESS => 'dirawat',
            $this->status === self::STATUS_COMPLETED => 'selesai',
            default => 'dibatalkan',
        };
    }
}
