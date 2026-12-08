<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Models\Service;
use App\Models\Testimonial;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        $layanan = Service::aktif()->orderBy('harga')->get();

        $galeri = Gallery::tampil()->latest('id')->limit(12)->get();

        // Admin belum menampilkan foto apa pun: tampilkan ilustrasi bawaan supaya galeri tetap menarik
        if ($galeri->isEmpty()) {
            $galeri = collect(Gallery::ILUSTRASI)->flatMap(fn (array $gambar, string $kategori) => collect($gambar)->map(
                fn (string $path, int $i) => new Gallery([
                    'kategori' => $kategori,
                    'judul' => Gallery::LABEL[$kategori] . ' Hugo Petshop',
                    'image_path' => $path,
                ])
            ))->values();
        }

        return view('landing.index', [
            'grooming' => $layanan->where('kategori', Service::KATEGORI_GROOMING)->values(),
            'penitipan' => $layanan->where('kategori', Service::KATEGORI_PENITIPAN)->values(),
            'galeri' => $galeri,
            'testimoni' => Testimonial::latest('id')->limit(6)->get(),
        ]);
    }
}
