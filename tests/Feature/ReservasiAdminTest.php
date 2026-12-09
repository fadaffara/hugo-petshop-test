<?php

namespace Tests\Feature;

use App\Models\Pet;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Reservasi Admin: tambah reservasi (walk-in / pelanggan terdaftar), filter rentang tanggal & sumber, data resmi toko. */
class ReservasiAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pelanggan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('email', 'admin@hugopetshop.com')->firstOrFail();
        $this->pelanggan = User::where('email', 'pelanggan@hugopetshop.com')->firstOrFail();
    }

    private function dataDasar(array $ubah = []): array
    {
        return $ubah + [
            'tipe_pelanggan' => 'walkin', 'sumber' => 'telepon',
            'nama_pemilik' => 'Budi Tamu', 'no_hp_pemilik' => '0813 2222 3333',
            'nama_hewan' => 'Oyen', 'berat_kg' => '4,2', 'jenis_hewan' => 'kucing', 'jenis_kelamin' => 'jantan',
            'kondisi_sehat' => '1', 'vaksin_valid' => '1', 'ada_kutu' => '0', 'galak_agresif' => '0',
            'service_id' => Service::where('nama_paket', 'Cukur Bulu Belum Mandi')->value('id'),
            'tanggal' => today()->addDays(3)->toDateString(), 'jam' => '10:00', 'pembayaran' => 'tunai',
        ];
    }

    public function test_walk_in_tanpa_akun_dan_tidak_membuat_user(): void
    {
        $jumlahUser = User::count();

        $this->actingAs($this->admin)->post(route('admin.reservasi.store'), $this->dataDasar([
            'email_pemilik' => $this->pelanggan->email, // walk-in tetap tidak ditautkan ke akun
        ]))->assertSessionDoesntHaveErrors([], null, 'manual')->assertSessionHas('sukses');

        $r = Reservation::latest('id')->first();
        $this->assertSame([null, null, 'telepon', Reservation::DISETUJUI], [$r->user_id, $r->pet_id, $r->sumber, $r->status]);
        $this->assertSame($jumlahUser, User::count());
    }

    public function test_pelanggan_terdaftar_dengan_anabul_terdaftar(): void
    {
        $momo = $this->pelanggan->pets()->where('nama_hewan', 'Momo')->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.reservasi.store'), $this->dataDasar([
            'tipe_pelanggan' => 'terdaftar', 'sumber' => 'datang_langsung', 'user_id' => $this->pelanggan->id, 'pet_id' => $momo->id,
            'nama_pemilik' => $this->pelanggan->name, 'nama_hewan' => 'Ketik Salah', 'jenis_hewan' => 'anjing', 'pembayaran' => 'belum',
        ]))->assertSessionDoesntHaveErrors([], null, 'manual')->assertSessionHas('sukses');

        $r = Reservation::latest('id')->first();
        $this->assertSame([$this->pelanggan->id, $momo->id, 'datang_langsung', 'Momo', 'kucing', Reservation::MENUNGGU_PEMBAYARAN],
            [$r->user_id, $r->pet_id, $r->sumber, $r->nama_hewan, $r->jenis_hewan, $r->status]);
        $this->assertSame($this->pelanggan->email, $r->email_pemilik);
    }

    public function test_pelanggan_terdaftar_wajib_dipilih_dan_anabul_harus_miliknya(): void
    {
        $this->actingAs($this->admin)->post(route('admin.reservasi.store'), $this->dataDasar(['tipe_pelanggan' => 'terdaftar']))
            ->assertSessionHasErrors('user_id', null, 'manual');

        $lain = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $petLain = $lain->pets()->create(['nama_hewan' => 'Asing', 'jenis_hewan' => 'kucing', 'jenis_kelamin' => 'betina', 'berat_kg' => 3, 'status_vaksin' => 'sudah_vaksin']);

        $this->actingAs($this->admin)->post(route('admin.reservasi.store'), $this->dataDasar([
            'tipe_pelanggan' => 'terdaftar', 'user_id' => $this->pelanggan->id, 'pet_id' => $petLain->id,
        ]))->assertSessionHasErrors('pet_id', null, 'manual');

        $this->assertSame(0, Reservation::where('pet_id', $petLain->id)->count());
    }

    public function test_sumber_lama_manual_ditolak(): void
    {
        $this->actingAs($this->admin)->post(route('admin.reservasi.store'), $this->dataDasar(['sumber' => 'manual']))
            ->assertSessionHasErrors('sumber', null, 'manual');
    }

    public function test_filter_rentang_tanggal_dan_sumber(): void
    {
        $lihat = fn (array $q) => $this->actingAs($this->admin)->get(route('admin.reservasi.index', $q))->assertOk()->viewData('daftar')->pluck('nama_hewan')->sort()->values()->all();

        // Seeder: Coco (-32 hari), Momo (+2), Bruno pet hotel (+5 s/d +7), Kiko telepon (hari ini)
        $this->assertSame(['Kiko', 'Momo'], $lihat(['date_from' => today()->toDateString(), 'date_to' => today()->addDays(2)->toDateString()]));
        $this->assertSame(['Bruno'], $lihat(['date_from' => today()->addDays(6)->toDateString()]));
        $this->assertSame(['Coco'], $lihat(['date_to' => today()->subDays(1)->toDateString()]));
        $this->assertSame(['Kiko'], $lihat(['sumber' => 'telepon']));
        $this->assertSame([], $lihat(['sumber' => 'datang_langsung']));
    }

    public function test_bukti_ditolak_tampil_upload_ulang(): void
    {
        $r = Reservation::where('nama_hewan', 'Bruno')->firstOrFail();
        $r->update(['ditolak_at' => now(), 'alasan_tolak_bukti' => 'Nominal tidak sesuai DP']);

        $this->actingAs($this->admin)->get(route('admin.reservasi.index'))->assertSee('Upload ulang bukti')->assertSee('Ditolak: Nominal tidak sesuai DP');
    }

    public function test_data_resmi_toko_tampil(): void
    {
        $this->get(route('landing'))->assertOk()->assertSee('hugopetshoppwt@gmail.com')->assertSee('Ulasan Google');
        $this->actingAs($this->admin)->get(route('admin.pengaturan.index'))->assertOk()
            ->assertSee('0462426036')->assertSee('Julio Adinugroho')->assertSee('hugopetshoppwt@gmail.com');

        $r = $this->pelanggan->reservations()->where('status', Reservation::MENUNGGU_PEMBAYARAN)->firstOrFail();
        $this->actingAs($this->pelanggan)->get(route('dashboard.riwayat.show', $r))->assertOk()->assertSee('0462426036')->assertSee('a.n. Julio Adinugroho');
        $this->actingAs($this->pelanggan)->get(route('dashboard.reservasi.create'))->assertOk()->assertSee('0462426036');
    }
}
