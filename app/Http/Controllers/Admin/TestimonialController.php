<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use App\Support\GambarUpload;
use App\Support\PesanValidasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Testimoni pelanggan + balasan admin (foto opsional, dikecilkan maks. 800 px). */
class TestimonialController extends Controller
{
    private const DIR = 'testimonials';

    private const ATRIBUT = [
        'nama_pemilik' => 'Nama pemilik',
        'nama_hewan' => 'Nama hewan',
        'jenis_hewan' => 'Jenis hewan',
        'pesan_pelanggan' => 'Ulasan pelanggan',
        'balasan_admin' => 'Balasan admin',
        'foto' => 'Foto',
    ];

    public function index(): View
    {
        return view('admin.master.testimoni.index', ['testimoni' => Testimonial::latest('id')->paginate(15)]);
    }

    public function create(): View
    {
        return view('admin.master.testimoni.create', ['testimoni' => new Testimonial(['jenis_hewan' => 'kucing'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        Testimonial::create($this->isi($data) + [
            'foto_path' => $request->hasFile('foto') ? GambarUpload::simpan($request->file('foto'), self::DIR, 'testimoni', 800) : null,
        ]);

        return redirect()->route('admin.master.testimoni.index')->with('sukses', "Testimoni dari {$data['nama_pemilik']} ditambahkan.");
    }

    public function edit(Testimonial $testimoni): View
    {
        return view('admin.master.testimoni.edit', ['testimoni' => $testimoni]);
    }

    public function update(Request $request, Testimonial $testimoni): RedirectResponse
    {
        $data = $this->validasi($request);
        $lama = $testimoni->foto_path;

        $testimoni->fill($this->isi($data));

        if ($request->hasFile('foto')) {
            $testimoni->foto_path = GambarUpload::simpan($request->file('foto'), self::DIR, 'testimoni', 800);
        } elseif ($request->boolean('hapus_foto')) {
            $testimoni->foto_path = null;
        }

        $testimoni->save();

        if ($lama && $lama !== $testimoni->foto_path) {
            GambarUpload::hapus($lama);
        }

        return redirect()->route('admin.master.testimoni.index')->with('sukses', 'Testimoni diperbarui.');
    }

    public function destroy(Testimonial $testimoni): RedirectResponse
    {
        GambarUpload::hapus($testimoni->foto_path);
        $testimoni->delete();

        return back()->with('sukses', "Testimoni dari {$testimoni->nama_pemilik} dihapus.");
    }

    /** @return array<string,mixed> */
    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama_pemilik' => ['required', 'string', 'max:100'],
            'nama_hewan' => ['required', 'string', 'max:80'],
            'jenis_hewan' => ['required', Rule::in(['kucing', 'anjing'])],
            'pesan_pelanggan' => ['required', 'string', 'max:1000'],
            'balasan_admin' => ['nullable', 'string', 'max:1000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'hapus_foto' => ['nullable', 'boolean'],
        ], PesanValidasi::id(), self::ATRIBUT);
    }

    private function isi(array $data): array
    {
        return [
            'nama_pemilik' => $data['nama_pemilik'],
            'nama_hewan' => $data['nama_hewan'],
            'jenis_hewan' => $data['jenis_hewan'],
            'pesan_pelanggan' => $data['pesan_pelanggan'],
            'balasan_admin' => $data['balasan_admin'] ?? null,
        ];
    }
}
