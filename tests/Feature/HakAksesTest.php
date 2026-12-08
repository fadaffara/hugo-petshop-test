<?php

namespace Tests\Feature;

use App\Models\Pet;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** RBAC, anti-IDOR, validasi upload, dan API milik sendiri. */
class HakAksesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pelangganA;
    private User $pelangganB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $this->pelangganA = User::where('email', 'pelanggan@hugopetshop.com')->firstOrFail();
        $this->pelangganB = User::factory()->create(['no_wa' => '6281299990000']);
        $this->pelangganB->pets()->create(['nama_hewan' => 'Kiki', 'jenis_hewan' => 'kucing', 'jenis_kelamin' => 'betina', 'berat_kg' => 3, 'status_vaksin' => 'sudah_vaksin']);
    }

    public function test_tamu_dialihkan_ke_login(): void
    {
        foreach (['/admin/dashboard', '/admin/reservations', '/admin/settings', '/dashboard', '/dashboard/pets', '/dashboard/riwayat/1', '/profile'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->getJson('/api/pets')->assertUnauthorized();
        $this->getJson('/api/reservations')->assertUnauthorized();
    }

    public function test_pelanggan_ditolak_dari_admin_dan_admin_dialihkan_dari_dashboard(): void
    {
        foreach (['/admin/dashboard', '/admin/reservations', '/admin/rapor', '/admin/rapor/1/pdf', '/admin/reservations/rekap/xlsx'] as $url) {
            $this->actingAs($this->pelangganA)->get($url)->assertRedirect(route('dashboard'));
        }
        $this->actingAs($this->pelangganA)->post('/admin/reservations/1/setujui')->assertRedirect(route('dashboard'));
        $this->actingAs($this->pelangganA)->getJson('/admin/reservations/slot-grooming?tanggal=2030-01-01')->assertForbidden();

        $this->actingAs($this->admin)->get('/dashboard')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($this->admin)->get('/dashboard/pets')->assertRedirect(route('admin.dashboard'));
    }

    public function test_pelanggan_tidak_bisa_mengakses_data_pelanggan_lain(): void
    {
        $petA = $this->pelangganA->pets()->first();
        $resA = $this->pelangganA->reservations()->first();
        $selesaiA = $this->pelangganA->reservations()->where('status', Reservation::SELESAI)->firstOrFail();
        $tungguA = $this->pelangganA->reservations()->where('status', Reservation::MENUNGGU_PEMBAYARAN)->firstOrFail();

        $b = $this->actingAs($this->pelangganB);
        $b->get("/dashboard/riwayat/{$resA->id}")->assertNotFound();
        $b->get("/dashboard/riwayat/{$selesaiA->id}/report-card.pdf")->assertNotFound();
        $b->post("/dashboard/riwayat/{$tungguA->id}/bukti", ['bukti' => UploadedFile::fake()->image('b.png'), 'metode_bayar' => 'qris'])->assertNotFound();
        $b->put("/dashboard/pets/{$petA->id}", ['nama_hewan' => 'Dibajak', 'jenis_hewan' => 'kucing', 'jenis_kelamin' => 'betina', 'berat_kg' => 3, 'status_vaksin' => 'sudah_vaksin'])->assertNotFound();
        $b->delete("/dashboard/pets/{$petA->id}")->assertNotFound();
        $this->assertSame($petA->nama_hewan, $petA->fresh()->nama_hewan);
        $this->assertSame(Reservation::MENUNGGU_PEMBAYARAN, $tungguA->fresh()->status);

        // reservasi memakai anabul orang lain ditolak validasi
        $b->post('/dashboard/reservasi', ['service_id' => 1, 'pet_id' => $petA->id])->assertSessionHasErrors('pet_id');

        // pemilik tetap bisa
        $this->actingAs($this->pelangganA)->get("/dashboard/riwayat/{$selesaiA->id}/report-card.pdf")->assertOk();
    }

    public function test_api_hanya_data_sendiri_kecuali_admin(): void
    {
        $ids = collect($this->actingAs($this->pelangganB)->getJson('/api/pets')->assertOk()->json('data'))->pluck('user_id')->unique()->all();
        $this->assertSame([$this->pelangganB->id], $ids);

        $res = collect($this->actingAs($this->pelangganB)->getJson('/api/reservations')->assertOk()->json('data'));
        $this->assertCount(0, $res);

        $semua = $this->actingAs($this->admin)->getJson('/api/pets')->assertOk()->json('data');
        $this->assertCount(Pet::count(), $semua);
    }

    public function test_upload_bukan_gambar_ditolak(): void
    {
        $tungguA = $this->pelangganA->reservations()->where('status', Reservation::MENUNGGU_PEMBAYARAN)->firstOrFail();
        $a = $this->actingAs($this->pelangganA);

        $a->post("/dashboard/riwayat/{$tungguA->id}/bukti", ['bukti' => UploadedFile::fake()->create('x.php', 10, 'application/x-php'), 'metode_bayar' => 'qris'])->assertSessionHasErrors('bukti');
        $a->post("/dashboard/riwayat/{$tungguA->id}/bukti", ['bukti' => UploadedFile::fake()->create('x.svg', 10, 'image/svg+xml'), 'metode_bayar' => 'qris'])->assertSessionHasErrors('bukti');
        $a->post("/dashboard/riwayat/{$tungguA->id}/bukti", ['bukti' => UploadedFile::fake()->image('besar.png')->size(5000), 'metode_bayar' => 'qris'])->assertSessionHasErrors('bukti');
        $this->assertSame(Reservation::MENUNGGU_PEMBAYARAN, $tungguA->fresh()->status);

        $this->actingAs($this->admin)->put('/admin/settings', ['qris' => UploadedFile::fake()->create('q.pdf', 10, 'application/pdf')])->assertSessionHasErrors('qris');
    }

    public function test_admin_bisa_ganti_password_di_pengaturan(): void
    {
        $this->actingAs($this->admin)->from('/admin/settings')->put('/password', [
            'current_password' => 'password123', 'password' => 'sandiBaru99', 'password_confirmation' => 'sandiBaru99',
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/settings');

        $this->assertTrue(Hash::check('sandiBaru99', $this->admin->fresh()->password));
    }
}
