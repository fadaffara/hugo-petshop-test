<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/** Pengaturan jadwal (satu baris). Ambil lewat ScheduleSetting::aktif(). */
class ScheduleSetting extends Model
{
    public const HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 0 => 'Minggu'];

    protected $fillable = [
        'kuota_grooming_per_jam', 'durasi_slot_menit', 'jam_buka', 'istirahat_mulai', 'istirahat_selesai',
        'last_slot_weekday', 'last_slot_sunday', 'kapasitas_kucing', 'kapasitas_anjing', 'checkin_mulai', 'checkout_batas',
    ];

    protected function casts(): array
    {
        return [
            'jam_buka' => 'array',
            'kuota_grooming_per_jam' => 'integer',
            'durasi_slot_menit' => 'integer',
            'kapasitas_kucing' => 'integer',
            'kapasitas_anjing' => 'integer',
        ];
    }

    private static ?self $cache = null;

    public static function bawaan(): array
    {
        $jam = [];
        foreach (self::HARI as $n => $_) {
            $jam[(string) $n] = ['buka' => true, 'mulai' => '09:00', 'selesai' => $n === 0 ? '17:00' : '20:00'];
        }

        return [
            'kuota_grooming_per_jam' => 4,
            'durasi_slot_menit' => 60,
            'jam_buka' => $jam,
            'istirahat_mulai' => '12:00',
            'istirahat_selesai' => '13:00',
            'last_slot_weekday' => '18:00',
            'last_slot_sunday' => '15:00',
            'kapasitas_kucing' => 18,
            'kapasitas_anjing' => 8,
            'checkin_mulai' => '09:00',
            'checkout_batas' => '12:00',
        ];
    }

    public static function aktif(): self
    {
        if (self::$cache) {
            return self::$cache;
        }

        try {
            return self::$cache = static::query()->first() ?? static::query()->create(self::bawaan());
        } catch (Throwable) {
            return new self(self::bawaan());
        }
    }

    public static function lupakan(): void
    {
        self::$cache = null;
    }

    /** "18:00:00" -> "18:00" */
    public static function hm(?string $jam): ?string
    {
        return $jam ? substr($jam, 0, 5) : null;
    }

    /** @return array{buka:bool,mulai:string,selesai:string} */
    public function jamHari(CarbonInterface $tanggal): array
    {
        $d = $this->jam_buka[(string) $tanggal->dayOfWeek] ?? null;

        return [
            'buka' => (bool) ($d['buka'] ?? false),
            'mulai' => $d['mulai'] ?? '09:00',
            'selesai' => $d['selesai'] ?? '17:00',
        ];
    }

    public function lastSlot(CarbonInterface $tanggal): string
    {
        return self::hm($tanggal->isSunday() ? $this->last_slot_sunday : $this->last_slot_weekday);
    }

    /** Daftar jam mulai sesi grooming pada tanggal tsb ("09:00", "10:00", ...). */
    public function slotGrooming(CarbonInterface $tanggal): array
    {
        $hari = $this->jamHari($tanggal);
        if (! $hari['buka']) {
            return [];
        }

        $durasi = max(15, $this->durasi_slot_menit);
        $menit = fn (string $hm) => ((int) substr($hm, 0, 2)) * 60 + (int) substr($hm, 3, 2);
        $mulai = $menit($hari['mulai']);
        $akhir = min($menit($this->lastSlot($tanggal)), $menit($hari['selesai']) - $durasi);
        $istMulai = $this->istirahat_mulai ? $menit(self::hm($this->istirahat_mulai)) : null;
        $istSelesai = $this->istirahat_selesai ? $menit(self::hm($this->istirahat_selesai)) : null;

        $slot = [];
        for ($t = $mulai; $t <= $akhir; $t += $durasi) {
            if ($istMulai !== null && $istSelesai !== null && $t >= $istMulai && $t < $istSelesai) {
                continue;
            }
            $slot[] = sprintf('%02d:%02d', intdiv($t, 60), $t % 60);
        }

        return $slot;
    }

    public function kapasitas(string $jenis): int
    {
        return $jenis === 'kucing' ? $this->kapasitas_kucing : $this->kapasitas_anjing;
    }

    /** Ringkasan teks jam buka, mis. "Senin–Sabtu 09.00–20.00 · Minggu 09.00–17.00". */
    public function ringkasanJamBuka(): string
    {
        $f = fn ($d) => $d['buka'] ? str_replace(':', '.', $d['mulai']) . '–' . str_replace(':', '.', $d['selesai']) : 'Tutup';
        $hari = $this->jam_buka;
        $senin = $f($hari['1'] ?? []);
        $seragam = collect(['1', '2', '3', '4', '5', '6'])->every(fn ($n) => $f($hari[$n] ?? ['buka' => false]) === $senin);

        if ($seragam) {
            return "Senin–Sabtu {$senin} · Minggu " . $f($hari['0'] ?? ['buka' => false]);
        }

        return collect(self::HARI)->map(fn ($nama, $n) => $nama . ' ' . $f($hari[(string) $n] ?? ['buka' => false]))->implode(' · ');
    }
}
