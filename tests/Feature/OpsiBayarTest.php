<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Pelanggan beralih DP ↔ Lunas 100% di detail reservasi; nominal dihitung ulang saat upload bukti. */
class OpsiBayarTest extends TestCase
{
    use RefreshDatabase;

    private User $pelanggan;
    private Reservation $r;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed();
        $this->pelanggan = User::where('email', 'pelanggan@hugopetshop.com')->firstOrFail();
        // Seeder: Pet Hotel Large 2 hari = 160.000, DP 50% = 80.000, menunggu pembayaran
        $this->r = $this->pelanggan->reservations()->where('status', Reservation::MENUNGGU_PEMBAYARAN)->firstOrFail();
    }

    private function upload(array $data)
    {
        return $this->actingAs($this->pelanggan)->post(route('dashboard.riwayat.bukti', $this->r), $data + [
            'bukti' => UploadedFile::fake()->image('bukti.jpg'), 'metode_bayar' => 'qris',
        ]);
    }

    public function test_detail_menampilkan_pilihan_dp_dan_lunas(): void
    {
        $this->actingAs($this->pelanggan)->get(route('dashboard.riwayat.show', $this->r))
            ->assertOk()->assertSee('DP 50% (Rp 80.000)')->assertSee('Lunas 100% (Rp 160.000)');
    }

    public function test_pilih_lunas_memperbarui_nominal(): void
    {
        $this->upload(['opsi_bayar' => 'lunas'])->assertSessionHasNoErrors();

        $r = $this->r->fresh();
        $this->assertSame(['lunas', 100, 160000, 0, Reservation::MENUNGGU_VERIFIKASI], [$r->opsi_bayar, $r->dp_persen, $r->nominal_dp, $r->sisa_bayar, $r->status]);
    }

    public function test_kembali_ke_dp_setelah_lunas(): void
    {
        $this->r->update(['opsi_bayar' => 'lunas', 'dp_persen' => 100, 'nominal_dp' => 160000, 'sisa_bayar' => 0]);

        $this->upload(['opsi_bayar' => 'dp'])->assertSessionHasNoErrors();

        $r = $this->r->fresh();
        $this->assertSame(['dp', 50, 80000, 80000], [$r->opsi_bayar, $r->dp_persen, $r->nominal_dp, $r->sisa_bayar]);
    }

    public function test_tanpa_opsi_nominal_tetap_dan_opsi_asing_ditolak(): void
    {
        $this->upload(['opsi_bayar' => 'cicil'])->assertSessionHasErrors('opsi_bayar');
        $this->upload([])->assertSessionHasNoErrors();

        $this->assertSame(['dp', 80000], [$this->r->fresh()->opsi_bayar, $this->r->fresh()->nominal_dp]);
    }
}
