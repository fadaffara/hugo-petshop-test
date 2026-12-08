<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Support\GambarUpload;
use App\Support\PesanValidasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Galeri Fasilitas (/admin/master/galleries): foto disimpan di storage/app/public/galleries (maks. 1600 px).
 * Foto dengan is_published = false tidak tampil di halaman depan.
 */
class GalleryController extends Controller
{
    private const DIR = 'galleries';

    private const ATRIBUT = ['kategori' => 'Kategori', 'judul' => 'Judul', 'foto' => 'Foto'];

    public function index(Request $request): View
    {
        $kategori = in_array($request->query('kategori'), Gallery::KATEGORI, true) ? $request->query('kategori') : null;

        return view('admin.master.galeri.index', [
            'kategori' => $kategori,
            'galeri' => Gallery::query()->when($kategori, fn ($q) => $q->where('kategori', $kategori))->latest('id')->paginate(24)->withQueryString(),
            'jumlah' => Gallery::query()->selectRaw('kategori, COUNT(*) AS total')->groupBy('kategori')->pluck('total', 'kategori'),
            'total' => Gallery::query()->count(),
            'tampil' => Gallery::query()->tampil()->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('unggah', [
            'kategori' => ['required', Rule::in(Gallery::KATEGORI)],
            'judul' => ['required', 'string', 'max:100'],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ], PesanValidasi::id(), self::ATRIBUT);

        Gallery::create([
            'kategori' => $data['kategori'],
            'judul' => $data['judul'],
            'image_path' => GambarUpload::simpan($request->file('foto'), self::DIR, 'galeri', 1600),
            'is_published' => $request->boolean('is_published', true),
        ]);

        return redirect()->route('admin.master.galeri.index', ['kategori' => $data['kategori']])
            ->with('sukses', "Foto \"{$data['judul']}\" ditambahkan ke galeri " . Gallery::LABEL[$data['kategori']] . '.');
    }

    /** Ubah judul/kategori, dan opsional ganti foto. */
    public function update(Request $request, Gallery $galeri): RedirectResponse
    {
        $data = $request->validate([
            'kategori' => ['required', Rule::in(Gallery::KATEGORI)],
            'judul' => ['required', 'string', 'max:100'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ], PesanValidasi::id(), self::ATRIBUT);

        $lama = $galeri->image_path;
        $galeri->fill(['kategori' => $data['kategori'], 'judul' => $data['judul']]);

        if ($request->hasFile('foto')) {
            $galeri->image_path = GambarUpload::simpan($request->file('foto'), self::DIR, 'galeri', 1600);
        }

        $galeri->save();

        if ($lama !== $galeri->image_path) {
            GambarUpload::hapus($lama);
        }

        return back()->with('sukses', "Foto \"{$galeri->judul}\" diperbarui.");
    }

    /** Toggle "Tampil di landing". */
    public function toggle(Gallery $galeri): RedirectResponse
    {
        $galeri->update(['is_published' => ! $galeri->is_published]);

        return back()->with('sukses', $galeri->is_published
            ? "\"{$galeri->judul}\" sekarang tampil di halaman depan."
            : "\"{$galeri->judul}\" disembunyikan dari halaman depan.");
    }

    public function destroy(Gallery $galeri): RedirectResponse
    {
        GambarUpload::hapus($galeri->image_path);
        $galeri->delete();

        return back()->with('sukses', "Foto \"{$galeri->judul}\" dihapus dari galeri.");
    }
}
