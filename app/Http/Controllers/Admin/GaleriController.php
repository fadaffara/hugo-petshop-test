<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Support\GambarUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GaleriController extends Controller
{
    public function index(Request $request): View
    {
        $kat = array_key_exists((string) $request->query('kategori'), Gallery::KATEGORI) ? $request->query('kategori') : null;
        $semua = Gallery::orderBy('urutan')->orderBy('id')->get();

        return view('admin.galeri', [
            'kat' => $kat,
            'daftar' => $kat ? $semua->where('kategori', $kat) : $semua,
            'hitung' => $semua->countBy('kategori'),
            'total' => $semua->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'foto' => ['required', 'array', 'min:1', 'max:10'],
            'foto.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'judul' => ['required', 'string', 'max:120'],
            'kategori' => ['required', Rule::in(array_keys(Gallery::KATEGORI))],
            'is_published' => ['nullable', 'boolean'],
        ], [
            'foto.required' => 'Pilih minimal satu foto.',
            'foto.*.image' => 'File harus berupa gambar JPG/PNG.',
            'foto.*.max' => 'Ukuran foto maksimal 3 MB.',
            'judul.required' => 'Judul/keterangan wajib diisi.',
        ]);

        $urutan = (int) Gallery::max('urutan');
        foreach ($request->file('foto') as $i => $file) {
            Gallery::create([
                'kategori' => $data['kategori'],
                'judul' => $data['judul'],
                'image_path' => GambarUpload::simpan($file, 'galeri', $data['judul'] . '-' . $i, 1600),
                'is_published' => $request->boolean('is_published'),
                'urutan' => ++$urutan,
            ]);
        }

        return back()->with('sukses', count($request->file('foto')) . ' foto berhasil diupload.');
    }

    public function update(Request $request, Gallery $gallery): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:120'],
            'kategori' => ['required', Rule::in(array_keys(Gallery::KATEGORI))],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);
        if ($request->hasFile('foto')) {
            GambarUpload::hapus($gallery->image_path);
            $data['image_path'] = GambarUpload::simpan($request->file('foto'), 'galeri', $data['judul'], 1600);
        }
        unset($data['foto']);
        $gallery->update($data);

        return back()->with('sukses', 'Foto diperbarui.');
    }

    public function toggle(Gallery $gallery): RedirectResponse
    {
        $gallery->update(['is_published' => ! $gallery->is_published]);

        return back()->with('sukses', $gallery->is_published ? 'Foto ditampilkan di landing page.' : 'Foto disembunyikan dari landing page.');
    }

    public function destroy(Gallery $gallery): RedirectResponse
    {
        GambarUpload::hapus($gallery->image_path);
        $gallery->delete();

        return back()->with('sukses', 'Foto dihapus.');
    }
}
