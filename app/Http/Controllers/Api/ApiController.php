<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Models\Pet;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\Testimonial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** REST API read-only. Struktur: { "data": [...] } (+ "meta" untuk data berhalaman). */
class ApiController extends Controller
{
    public function services(): JsonResponse
    {
        $data = Service::aktif()->orderBy('kategori')->orderBy('urutan')->get()->map(fn (Service $s) => [
            'id' => $s->id,
            'kategori' => $s->kategori,
            'nama_paket' => $s->nama_paket,
            'deskripsi' => $s->deskripsi,
            'jenis_hewan' => $s->jenis_hewan,
            'harga' => $s->harga,
            'harga_per_ukuran' => $s->isPetHotel() ? [
                'small' => $s->harga_small, 'medium' => $s->harga_medium, 'large' => $s->harga_large, 'kucing' => $s->harga_kucing,
            ] : null,
            'harga_mulai' => $s->hargaMulai(),
            'durasi_menit' => $s->durasi_menit,
            'isi_paket' => $s->daftarIsi(),
            'syarat' => (array) $s->syarat,
            'dp_persen' => $s->dpPersenEfektif(),
            'foto_url' => $s->fotoUrl(),
        ]);

        return response()->json(['data' => $data]);
    }

    public function galleries(): JsonResponse
    {
        return response()->json(['data' => Gallery::tampil()->get()->map(fn (Gallery $g) => [
            'id' => $g->id, 'kategori' => $g->kategori, 'label_kategori' => $g->labelKategori(),
            'judul' => $g->judul, 'image_url' => $g->url(),
        ])]);
    }

    public function testimonials(): JsonResponse
    {
        return response()->json(['data' => Testimonial::tampil()->get()->map(fn (Testimonial $t) => [
            'id' => $t->id, 'nama_pemilik' => $t->nama_pemilik, 'nama_hewan' => $t->nama_hewan,
            'jenis_hewan' => $t->jenis_hewan, 'layanan' => $t->layanan, 'rating' => $t->rating, 'ulasan' => $t->ulasan, 'foto_url' => $t->fotoUrl(),
        ])]);
    }

    public function pets(Request $request): JsonResponse
    {
        $user = $request->user();
        $q = Pet::query()->latest();
        if (! $user->isAdmin()) {
            $q->where('user_id', $user->id);
        }

        return response()->json(['data' => $q->get()->map(fn (Pet $p) => [
            'id' => $p->id, 'user_id' => $p->user_id, 'nama_hewan' => $p->nama_hewan, 'jenis_hewan' => $p->jenis_hewan,
            'jenis_kelamin' => $p->jenis_kelamin, 'ras' => $p->ras, 'umur' => $p->umur, 'berat_kg' => $p->berat_kg,
            'ukuran_pet_hotel' => $p->ukuran(), 'status_vaksin' => $p->status_vaksin, 'catatan' => $p->catatan, 'foto_url' => $p->fotoUrl(),
        ])]);
    }

    public function reservations(Request $request): JsonResponse
    {
        $user = $request->user();
        $q = Reservation::with('service')->latest();
        if (! $user->isAdmin()) {
            $q->where('user_id', $user->id);
        }
        $hal = $q->paginate(min(100, max(1, (int) $request->query('per_page', 20))));

        return response()->json([
            'data' => collect($hal->items())->map(fn (Reservation $r) => [
                'id' => $r->id, 'nomor' => $r->nomor(), 'status' => $r->status, 'label_status' => $r->labelStatus(),
                'sumber' => $r->sumber, 'layanan' => $r->service?->kategori, 'paket' => $r->labelPaket(),
                'nama_pemilik' => $r->nama_pemilik, 'no_hp_pemilik' => $r->no_hp_pemilik,
                'hewan' => ['nama' => $r->nama_hewan, 'jenis' => $r->jenis_hewan, 'berat_kg' => $r->berat_kg],
                'tanggal' => $r->tanggal->toDateString(), 'jam' => $r->jam ? substr($r->jam, 0, 5) : null,
                'tanggal_checkout' => $r->tanggal_checkout?->toDateString(), 'jumlah_hari' => $r->jumlah_hari,
                'total_biaya' => $r->total_biaya, 'nominal_dp' => $r->nominal_dp, 'sisa_bayar' => $r->sisa_bayar,
                'opsi_bayar' => $r->opsi_bayar, 'metode_bayar' => $r->metode_bayar, 'is_lunas' => $r->is_lunas,
                'status_refund' => $r->status_refund, 'perlu_pertimbangan' => $r->perlu_pertimbangan,
                'dibuat' => $r->created_at->toIso8601String(),
            ]),
            'meta' => ['halaman' => $hal->currentPage(), 'per_halaman' => $hal->perPage(), 'total' => $hal->total()],
        ]);
    }
}
