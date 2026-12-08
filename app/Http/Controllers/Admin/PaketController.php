<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Support\GambarUpload;
use App\Support\PesanValidasi;
use App\Support\Toko;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaketController extends Controller
{
    public function index(): View
    {
        return view('admin.paket', [
            'paket' => Service::orderByRaw("kategori = 'pet_hotel'")->orderBy('urutan')->orderBy('id')->get(),
            'dpGlobal' => Toko::dpPersen(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $data['urutan'] = (int) Service::max('urutan') + 1;
        if ($request->hasFile('foto')) {
            $data['foto_path'] = GambarUpload::simpan($request->file('foto'), 'paket', $data['nama_paket'], 800);
        }
        Service::create($data);

        return back()->with('sukses', "Paket {$data['nama_paket']} ditambahkan.");
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $data = $this->validasi($request);
        if ($request->hasFile('foto')) {
            GambarUpload::hapus($service->foto_path);
            $data['foto_path'] = GambarUpload::simpan($request->file('foto'), 'paket', $data['nama_paket'], 800);
        }
        $service->update($data);

        return back()->with('sukses', "Paket {$service->nama_paket} diperbarui. Berlaku untuk reservasi baru.");
    }

    public function toggle(Service $service): RedirectResponse
    {
        $service->update(['is_active' => ! $service->is_active]);

        return back()->with('sukses', $service->nama_paket . ($service->is_active ? ' diaktifkan.' : ' dinonaktifkan (tidak tampil).'));
    }

    public function destroy(Service $service): RedirectResponse
    {
        if ($service->reservations()->exists()) {
            $service->update(['is_active' => false]);

            return back()->with('info', "{$service->nama_paket} sudah punya riwayat reservasi, jadi dinonaktifkan (bukan dihapus).");
        }

        GambarUpload::hapus($service->foto_path);
        $service->delete();

        return back()->with('sukses', 'Paket dihapus.');
    }

    private function validasi(Request $request): array
    {
        $kategori = $request->input('kategori');
        $wajibHotel = $kategori === Service::PET_HOTEL ? 'required' : 'nullable';

        $data = $request->validateWithBag('paket', [
            'kategori' => ['required', Rule::in([Service::GROOMING, Service::PET_HOTEL])],
            'nama_paket' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'jenis_hewan' => [$kategori === Service::GROOMING ? 'required' : 'nullable', Rule::in(['anjing', 'kucing', 'semua'])],
            'harga' => [$kategori === Service::GROOMING ? 'required' : 'nullable', 'integer', 'min:0', 'max:100000000'],
            'harga_small' => [$wajibHotel, 'integer', 'min:0'],
            'harga_medium' => [$wajibHotel, 'integer', 'min:0'],
            'harga_large' => [$wajibHotel, 'integer', 'min:0'],
            'harga_kucing' => [$wajibHotel, 'integer', 'min:0'],
            'durasi_menit' => ['nullable', 'integer', 'min:5', 'max:600'],
            'custom_dp_persen' => ['nullable', 'integer', 'min:0', 'max:100'],
            'isi_paket' => ['nullable', 'array', 'max:20'],
            'isi_paket.*' => ['nullable', 'string', 'max:150'],
            'syarat' => ['nullable', 'array', 'max:10'],
            'syarat.*' => ['nullable', 'string', 'max:200'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'is_active' => ['nullable', 'boolean'],
        ], PesanValidasi::id() + ['custom_dp_persen.max' => 'Custom DP maksimal 100%.'], [
            'nama_paket' => 'Nama paket', 'harga' => 'Harga', 'harga_small' => 'Harga Anjing Small', 'harga_medium' => 'Harga Anjing Medium',
            'harga_large' => 'Harga Anjing Large', 'harga_kucing' => 'Harga Kucing', 'custom_dp_persen' => 'Custom DP', 'jenis_hewan' => 'Untuk hewan',
        ]);

        $data['isi_paket'] = array_values(array_filter(array_map('trim', (array) ($data['isi_paket'] ?? [])), 'strlen'));
        $data['syarat'] = array_values(array_filter(array_map('trim', (array) ($data['syarat'] ?? [])), 'strlen'));
        $data['is_active'] = $request->boolean('is_active');
        if ($kategori === Service::PET_HOTEL) {
            $data['jenis_hewan'] = 'semua';
            $data['harga'] = null;
        } else {
            $data['harga_small'] = $data['harga_medium'] = $data['harga_large'] = $data['harga_kucing'] = null;
        }
        unset($data['foto']);

        return $data;
    }
}
