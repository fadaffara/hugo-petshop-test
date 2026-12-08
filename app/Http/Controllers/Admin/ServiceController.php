<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Support\PesanValidasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** CRUD paket layanan dan harga (tabel services). */
class ServiceController extends Controller
{
    private const ATRIBUT = [
        'kategori' => 'Kategori',
        'nama_paket' => 'Nama paket',
        'deskripsi' => 'Deskripsi',
        'jenis_hewan' => 'Jenis hewan',
        'harga' => 'Harga',
        'harga_kecil' => 'Harga Kecil (Small)',
        'harga_sedang' => 'Harga Sedang (Medium)',
        'harga_besar' => 'Harga Besar (Large)',
        'fasilitas' => 'Isi paket / fasilitas',
        'durasi_menit' => 'Durasi',
    ];

    public function index(): View
    {
        return view('admin.master.layanan.index', [
            'layanan' => Service::withCount('reservations')->orderBy('harga')->get()->groupBy('kategori'),
        ]);
    }

    public function create(Request $request): View
    {
        $kategori = in_array($request->query('kategori'), ['grooming', 'penitipan'], true) ? $request->query('kategori') : 'grooming';

        return view('admin.master.layanan.create', [
            'service' => new Service(['kategori' => $kategori, 'jenis_hewan' => $kategori === 'penitipan' ? 'kucing' : 'semua', 'is_active' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        Service::create($data);

        return redirect()->route('admin.master.layanan.index')->with('sukses', "Paket {$data['nama_paket']} ditambahkan.");
    }

    public function edit(Service $layanan): View
    {
        return view('admin.master.layanan.edit', [
            'service' => $layanan,
            'terpakai' => $layanan->reservations()->count(),
        ]);
    }

    public function update(Request $request, Service $layanan): RedirectResponse
    {
        $layanan->update($this->validasi($request, $layanan));

        return redirect()->route('admin.master.layanan.index')
            ->with('sukses', "Paket {$layanan->nama_paket} diperbarui. Harga baru hanya berlaku untuk reservasi berikutnya.");
    }

    public function destroy(Service $layanan): RedirectResponse
    {
        $jumlah = $layanan->reservations()->count();

        if ($jumlah > 0) {
            return back()->with('galat', "Paket {$layanan->nama_paket} sudah dipakai {$jumlah} reservasi sehingga tidak bisa dihapus. Nonaktifkan saja agar tidak muncul di form pelanggan.");
        }

        $layanan->delete();

        return back()->with('sukses', "Paket {$layanan->nama_paket} dihapus.");
    }

    /** Aktifkan atau nonaktifkan paket (paket nonaktif tidak tampil di halaman depan dan form reservasi). */
    public function toggle(Service $layanan): RedirectResponse
    {
        $layanan->update(['is_active' => ! $layanan->is_active]);

        return back()->with('sukses', $layanan->is_active
            ? "Paket {$layanan->nama_paket} diaktifkan."
            : "Paket {$layanan->nama_paket} dinonaktifkan.");
    }

    /** @return array<string,mixed> */
    private function validasi(Request $request, ?Service $service = null): array
    {
        $grooming = $request->input('kategori') === 'grooming';

        // Fasilitas diketik satu per baris di textarea
        if (is_string($request->input('fasilitas'))) {
            $request->merge(['fasilitas' => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $request->input('fasilitas'))), fn ($x) => $x !== ''))]);
        }

        $v = Validator::make($request->all(), [
            'kategori' => ['required', Rule::in(['grooming', 'penitipan'])],
            'nama_paket' => [
                'required', 'string', 'max:100',
                Rule::unique('services', 'nama_paket')->where('kategori', $request->input('kategori'))->ignore($service?->id),
            ],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'jenis_hewan' => ['required', Rule::in(['semua', 'kucing', 'anjing'])],
            'harga' => ['required', 'integer', 'min:0', 'max:100000000'],
            'harga_kecil' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'harga_sedang' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'harga_besar' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'fasilitas' => ['nullable', 'array', 'max:15'],
            'fasilitas.*' => ['string', 'max:100'],
            'durasi_menit' => $grooming ? ['nullable', 'integer', 'min:5', 'max:600'] : ['nullable'],
        ], PesanValidasi::id(), self::ATRIBUT);

        $v->after(function ($v) use ($request, $service) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $kategori = $request->input('kategori');
            $jenis = $request->input('jenis_hewan');

            if ($kategori === 'penitipan' && $jenis === 'semua') {
                $v->errors()->add('jenis_hewan', 'Pet Hotel harus untuk kucing atau anjing, karena kandang dihitung per jenis hewan.');
            }

            // Paket yang sudah punya reservasi: jangan ubah hal yang membuat data lama tidak konsisten
            if ($service && $service->reservations()->exists()) {
                if ($service->kategori !== $kategori) {
                    $v->errors()->add('kategori', 'Kategori tidak bisa diubah karena paket sudah memiliki reservasi.');
                } elseif ($jenis !== 'semua' && $service->reservations()->where('jenis_hewan', '<>', $jenis)->exists()) {
                    $v->errors()->add('jenis_hewan', 'Jenis hewan tidak bisa dipersempit karena sudah ada reservasi untuk jenis lain.');
                }
            }
        });

        $data = $v->validate();
        $data['is_active'] = $request->boolean('is_active');
        $data['durasi_menit'] = $grooming ? ($data['durasi_menit'] ?? null) : null;
        $data['fasilitas'] = ($data['fasilitas'] ?? []) ?: null;

        // Tarif per ukuran hanya untuk Pet Hotel anjing (berat menentukan Small/Medium/Large)
        $pakaiUkuran = ! $grooming && $request->input('jenis_hewan') === 'anjing';
        foreach (['harga_kecil', 'harga_sedang', 'harga_besar'] as $k) {
            $data[$k] = $pakaiUkuran ? ($data[$k] ?? null) : null;
        }

        return $data;
    }
}
