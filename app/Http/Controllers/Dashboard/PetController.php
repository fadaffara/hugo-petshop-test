<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Dashboard\Concerns\MilikPelanggan;
use App\Http\Requests\Dashboard\PetRequest;
use App\Models\Pet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Profil Anabul Saya: CRUD hewan peliharaan milik pelanggan yang sedang login. */
class PetController extends Controller
{
    use MilikPelanggan;

    public function index(Request $request): View
    {
        return view('dashboard.pets.index', [
            'pets' => $request->user()->pets()->withCount('reservations')->orderBy('nama_hewan')->get(),
        ]);
    }

    /**
     * ?kembali=reservasi dipakai tautan "Tambah anabul" di form reservasi:
     * setelah disimpan, pelanggan dikembalikan ke form reservasi dengan anabul baru sudah terpilih.
     */
    public function create(Request $request): View
    {
        return view('dashboard.pets.create', [
            'kembali' => $request->query('kembali') === 'reservasi' ? 'reservasi' : null,
            'serviceId' => $request->integer('service_id') ?: null,
        ]);
    }

    public function store(PetRequest $request): RedirectResponse
    {
        $pet = $request->user()->pets()->create($request->validated());

        if ($request->input('kembali') === 'reservasi') {
            return redirect()->route('dashboard.reservasi.create', array_filter([
                'pet_id' => $pet->id,
                'service_id' => $request->integer('service_id') ?: null,
            ]))->with('sukses', "{$pet->nama_hewan} berhasil ditambahkan. Lanjutkan reservasi Anda.");
        }

        return redirect()->route('dashboard.pets.index')->with('sukses', "{$pet->nama_hewan} berhasil ditambahkan.");
    }

    public function edit(Pet $pet): View
    {
        $this->pastikanMilikku($pet);

        return view('dashboard.pets.edit', ['pet' => $pet]);
    }

    public function update(PetRequest $request, Pet $pet): RedirectResponse
    {
        $this->pastikanMilikku($pet);

        $pet->update($request->validated());

        return redirect()->route('dashboard.pets.index')->with('sukses', "Profil {$pet->nama_hewan} diperbarui.");
    }

    public function destroy(Pet $pet): RedirectResponse
    {
        $this->pastikanMilikku($pet);

        if ($pet->punyaReservasiAktif()) {
            return back()->with('galat', "{$pet->nama_hewan} masih punya reservasi yang berjalan, jadi profilnya belum bisa dihapus.");
        }

        // Riwayat tetap utuh: reservasi menyimpan salinan nama dan data hewan, pet_id hanya menjadi kosong.
        $pet->delete();

        return redirect()->route('dashboard.pets.index')->with('sukses', "Profil {$pet->nama_hewan} dihapus. Riwayat perawatannya tetap tersimpan.");
    }
}
